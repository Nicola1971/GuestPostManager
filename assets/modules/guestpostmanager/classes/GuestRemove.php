<?php
/**
 * GuestRemove - takes links out of the articles
 *
 * The words, or the picture, stay. First a preview, then the change; the old
 * text is kept, so every change can be undone.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestRemove
{
    /** articles changed in one go */
    const MAX = 100;
    /** and links offered: PHP refuses forms with more than 1000 fields */
    const MAX_LINKS = 400;

    private $modx;
    private $store;
    private $links;
    private $posts;

    public function __construct($modx, GuestStore $store, GuestLinks $links, GuestPosts $posts)
    {
        $this->modx = $modx;
        $this->store = $store;
        $this->links = $links;
        $this->posts = $posts;
    }

    private function table()
    {
        return $this->store->table('guestposts_undo');
    }

    /** takes the links with these addresses out of a text: array(new text, items) */
    public static function unlink($html, array $urls)
    {
        $items = array();
        $html = (string)$html;
        $new = preg_replace_callback('~<!--.*?-->|<(script|style|textarea)\b[^>]*>.*?</\1\s*>|(<a\s[^>]*>)(.*?)</a\s*>~is', function ($m) use (&$items, $urls, $html) {
            $all = $m[0][0];
            if (empty($m[2][0]) || $m[2][1] < 0 || !in_array(GuestLinks::attr($m[2][0], 'href'), $urls, true)) {
                return $all;
            }
            // a place other links of the page can jump to stays
            $id = GuestLinks::attr($m[2][0], 'id') ?: GuestLinks::attr($m[2][0], 'name');
            $keep = $id !== '' ? '<a id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8', false) . '">' . $m[3][0] . '</a>' : $m[3][0];
            $from = max(0, $m[0][1] - 80);
            $items[] = array('url' => GuestLinks::attr($m[2][0], 'href'), 'old' => $all, 'new' => $keep, 'at' => $m[0][1], 'before' => mb_strcut($html, $from, $m[0][1] - $from, 'UTF-8'), 'after' => mb_strcut($html, $m[0][1] + strlen($all), 80, 'UTF-8'));
            return $keep;
        }, $html, -1, $n, PREG_OFFSET_CAPTURE);
        if ($new === null) {
            return array($html, array());
        }
        // the words around each place, as they are in the new text: the undo finds it again with them
        $gone = 0;
        foreach ($items as $k => $i) {
            $at = $i['at'] - $gone;
            $items[$k]['pre'] = (string)substr($new, max(0, $at - 40), min(40, $at));
            $items[$k]['post'] = (string)substr($new, $at + strlen($i['new']), 40);
            $gone += strlen($i['old']) - strlen($i['new']);
        }
        return array($new, $items);
    }

    private function text($docid)
    {
        $r = $this->store->rows('SELECT content FROM ' . $this->store->table('site_content') . ' WHERE id=' . (int)$docid);
        return count($r) ? (string)$r[0]['content'] : null;
    }

    /** the links of the client that are in the text: docid => addresses */
    public static function ofClient(array $ids, array $posts)
    {
        $out = array();
        foreach ($ids as $id) {
            if (isset($posts[$id])) {
                $out[$id] = $posts[$id]['deleted'] ? array() : array_column(array_filter($posts[$id]['paid'], function ($l) { return $l['present']; }), 'url');
            }
        }
        return $out;
    }

    /** what would change; $urls: docid => addresses to take out. Returns array(docs, skipped: docid => reason, more) */
    public function plan(array $urls)
    {
        $out = array('docs' => array(), 'skipped' => array(), 'more' => 0);
        $links = $n = 0;
        foreach ($urls as $id => $some) {
            if ($n >= self::MAX || ($n && $links + count($some) > self::MAX_LINKS)) {
                $out['more'] = count($urls) - $n;
                break;
            }
            $n++;
            $links += count($some);
            $old = $this->text($id);
            list($new, $items) = self::unlink($old, $some);
            if (!count($items)) {
                $out['skipped'][$id] = 'rm_none';
            } elseif ($this->modx->elementIsLocked(7, $id, true)) {
                $out['skipped'][$id] = 'rm_locked';
            } else {
                $out['docs'][$id] = array('items' => $items, 'old' => $old, 'new' => $new, 'hash' => sha1($old));
            }
        }
        return $out;
    }

    /**
     * does what the preview showed; $hashes: docid => hash of the text, $picks: docid => sha1 of the addresses to take out
     * Returns array(links, articles, changed in the meantime, not saved)
     */
    public function run(array $hashes, array $picks, $user)
    {
        $res = array(0, 0, 0, 0);
        $marked = $this->posts->marked();
        $agreed = $this->posts->agreements();
        $had = $this->links->byArticle(array_keys($hashes));
        $urls = array();
        foreach ($hashes as $id => $hash) {
            $some = isset($picks[$id]) ? $picks[$id] : array();
            if (count($some)) {
                $urls[$id] = array_column(array_filter(isset($had[$id]) ? $had[$id] : array(), function ($l) use ($some) { return $l['present'] && in_array(sha1($l['url']), $some, true); }), 'url');
            }
        }
        $plan = $this->plan($urls);
        $r = $this->store->rows('SELECT MAX(createdon) AS t FROM ' . $this->table());
        // the same time for all the articles of one change: it is its name
        $when = max(time(), (int)$r[0]['t'] + 1);
        foreach ($urls as $id => $some) {
            $d = isset($plan['docs'][$id]) ? $plan['docs'][$id] : null;
            if (!$d || $d['hash'] !== $hashes[$id]) {
                $res[2]++;
                continue;
            }
            $items = array_map(function ($i) {
                return array_map('base64_encode', array('old' => $i['old'], 'new' => $i['new'], 'pre' => $i['pre'], 'post' => $i['post']));
            }, $d['items']);
            $closed = isset($agreed[$id]) && $agreed[$id]['state'] === 'closed';
            $paid = isset($marked[$id]) && count(array_intersect($some, array_column(GuestLinks::paid($had[$id]), 'url')));
            // the old text is saved first, in base64: no charset of the table can change it. Until the agreement is closed here, the undo must not open it
            $this->modx->db->query('INSERT INTO ' . $this->table() . ' SET docid=' . (int)$id . ", items='" . base64_encode((string)json_encode($items)) . "', content='" . base64_encode($d['old']) . "', newhash='" . sha1($d['new'])
                . "', closed=1, createdon=" . $when . ', createdby=' . (int)$user . ', undone=1');
            $saved = $this->store->rows('SELECT id, content FROM ' . $this->table() . ' WHERE docid=' . (int)$id . ' AND createdon=' . $when);
            if (!count($saved) || base64_decode($saved[0]['content']) !== $d['old'] || !$this->write($id, $d['old'], $d['new'])) {
                $res[3]++;
                continue;
            }
            $this->links->reread($id, isset($marked[$id]));
            $close = false;
            if ($paid && !$closed) {
                // without any link of the client nothing is left to keep
                $now = $this->links->byArticle(array($id));
                $close = !count(array_filter(GuestLinks::paid(isset($now[$id]) ? $now[$id] : array()), function ($l) { return $l['present']; }));
            }
            if ($close) {
                $this->posts->save($id, array('state' => 'closed'), $user);
            }
            $this->modx->db->query('UPDATE ' . $this->table() . ' SET undone=0, closed=' . ($close ? 0 : 1) . ' WHERE id=' . (int)$saved[0]['id']);
            $res[0] += count($items);
            $res[1]++;
        }
        return $res;
    }

    private function write($docid, $old, $new)
    {
        $put = function ($text) use ($docid) {
            $this->modx->db->query('UPDATE ' . $this->store->table('site_content') . " SET content='" . $this->modx->db->escape($text) . "' WHERE id=" . (int)$docid);
        };
        $put($new);
        if ($this->text($docid) === $new) {
            return true;
        }
        $put($old);
        return false;
    }

    /** the last changes that can be undone: list of array(when, articles: id => title) */
    public function recent()
    {
        $out = array();
        foreach ($this->store->rows('SELECT u.docid, u.createdon, c.pagetitle FROM ' . $this->table() . ' u INNER JOIN ' . $this->store->table('site_content') . ' c ON c.id=u.docid WHERE u.undone=0 AND c.deleted=0' . $this->store->access() . ' ORDER BY u.id DESC LIMIT 300') as $r) {
            $out[(int)$r['createdon']][(int)$r['docid']] = $r['pagetitle'];
        }
        return array_slice($out, 0, 5, true);
    }

    /** puts the links back, in one article or in all the ones of a change: array(done, in part, not possible) */
    public function undo($when, $docid, $user)
    {
        $res = array(0, 0, 0);
        $marked = $this->posts->marked();
        foreach ($this->store->rows('SELECT u.* FROM ' . $this->table() . ' u INNER JOIN ' . $this->store->table('site_content') . ' c ON c.id=u.docid WHERE u.undone=0 AND c.deleted=0 AND u.createdon=' . (int)$when . ($docid ? ' AND u.docid=' . (int)$docid : '') . $this->store->access()) as $u) {
            $now = $this->modx->elementIsLocked(7, $u['docid'], true) ? null : $this->text($u['docid']);
            $new = $now;
            $lost = 0;
            if ($now !== null && sha1($now) === $u['newhash']) {
                $new = base64_decode($u['content']);
            } elseif ($now !== null) {
                // edited in the meantime: each link goes back where the words around are the same
                $put = array();
                foreach ((array)json_decode((string)base64_decode($u['items']), true) as $k => $i) {
                    $i = array_map('base64_decode', $i);
                    foreach (array(array($i['pre'], $i['post']), array($i['pre'], ''), array('', $i['post'])) as $side) {
                        $place = $side[0] . $i['new'] . $side[1];
                        if (strlen($side[0] . $side[1]) >= 10 && substr_count($now, $place) === 1) {
                            $put[] = array(strpos($now, $place) + strlen($side[0]), $k, $i);
                            continue 2;
                        }
                    }
                    $lost++;
                }
                // from the end, so the places before do not move
                rsort($put);
                foreach ($put as $p) {
                    $new = substr_replace($new, $p[2]['old'], $p[0], strlen($p[2]['new']));
                }
            }
            if ($now === null || $new === $now || !$this->write($u['docid'], $now, $new)) {
                $res[2]++;
                continue;
            }
            $this->modx->db->query('UPDATE ' . $this->table() . ' SET undone=' . time() . ' WHERE id=' . (int)$u['id']);
            $this->links->reread($u['docid'], isset($marked[(int)$u['docid']]));
            // the removal had closed the agreement
            if (!(int)$u['closed']) {
                $this->posts->save($u['docid'], array('state' => ''), $user);
            }
            $res[$lost ? 1 : 0]++;
        }
        return $res;
    }
}
