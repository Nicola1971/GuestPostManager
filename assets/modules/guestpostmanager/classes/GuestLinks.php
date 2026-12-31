<?php
/**
 * GuestLinks - links to other sites in the text of the articles
 *
 * The search only reads the articles. A link that is no longer in the text of
 * a guest post is not forgotten: that is how the module notices it is gone.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestLinks
{
    /** sites that are almost never the client of a guest post: the person can take them off the list */
    const COMMON = 'facebook.com instagram.com twitter.com x.com pinterest.com pinterest.it youtube.com youtu.be vimeo.com tiktok.com linkedin.com whatsapp.com wa.me t.me telegram.me google.com google.it goo.gl wikipedia.org wikimedia.org amazon.it amazon.com amazon.de amazon.fr amazon.es amazon.co.uk amzn.to amzn.eu amazon-adsystem.com';

    private $modx;
    private $store;
    private $ignored = null;

    public function __construct($modx, GuestStore $store)
    {
        $this->modx = $modx;
        $this->store = $store;
    }

    private function table()
    {
        return $this->store->table('guestposts_links');
    }

    // ------------------------------------------------------------ reading a text

    /** site of an address, without www; '' when it is not a web address */
    public static function host($url)
    {
        return preg_match('~^(?:https?:)?//(?:[^/?#@\s]*@)?([^/?#:\s]+)~i', $url, $m) && strpos($m[1], '.') ? preg_replace('/^www\./', '', rtrim(strtolower($m[1]), '.')) : '';
    }

    /** is this site in the list, by itself or with the main domain? */
    public static function inList($host, array $list)
    {
        for ($h = $host; strpos($h, '.'); $h = substr($h, strpos($h, '.') + 1)) {
            if (isset($list[$h])) {
                return true;
            }
        }
        return false;
    }

    public static function attr($tag, $name)
    {
        $m = array();
        if (!preg_match('/\s' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))/i', $tag, $m)) {
            return '';
        }
        $v = html_entity_decode((string)end($m), ENT_QUOTES, 'UTF-8');
        // an address saved with &amp;amp;
        return trim($name === 'href' && strpos($v, '&amp;') !== false ? html_entity_decode($v, ENT_QUOTES, 'UTF-8') : $v);
    }

    /** links of a text to other sites: url => array(url, host, label, rel, times) */
    public static function find($html, array $own = array())
    {
        $found = array();
        $html = preg_replace('/<!--.*?-->/s', ' ', (string)$html);
        if ($html === null || stripos($html, '<a') === false || !preg_match_all('~(<a\s[^>]*>)(.*?)(?=</a\s*>|<a\s|$)~is', $html, $all, PREG_SET_ORDER)) {
            return $found;
        }
        foreach ($all as $m) {
            $url = self::attr($m[1], 'href');
            $host = self::host($url);
            if ($host === '' || self::inList($host, $own)) {
                continue;
            }
            $label = trim((string)preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8')));
            if ($label === '' && preg_match('/<img\b[^>]*>/i', $m[2], $img)) {
                $label = self::attr($img[0], 'alt');
            }
            $rel = array_values(array_intersect(array('sponsored', 'nofollow', 'ugc'), preg_split('/[\s,]+/', strtolower(self::attr($m[1], 'rel')))));
            if (isset($found[$url])) {
                $found[$url]['times']++;
                $found[$url]['label'] = $found[$url]['label'] !== '' ? $found[$url]['label'] : $label;
                // the weakest one counts: one normal link is enough
                $rel = array_values(array_intersect(array_filter(explode(' ', $found[$url]['rel'])), $rel));
                $found[$url]['rel'] = implode(' ', $rel);
                continue;
            }
            $found[$url] = array('url' => $url, 'host' => $host, 'label' => $label, 'rel' => implode(' ', $rel), 'times' => 1);
        }
        return $found;
    }

    public function own()
    {
        $h = self::host(MODX_SITE_URL);
        return $h !== '' ? array($h => true) : array();
    }

    // ------------------------------------------------------------ search

    /** reads the whole site; $keep: docid => true, the guest posts. Returns array(links, articles) */
    public function scan(array $keep)
    {
        $content = $this->store->table('site_content');
        $own = $this->own();
        $last = 0;
        $links = $docs = 0;
        // links of articles that are gone, or that no longer have any
        $this->modx->db->query('DELETE l FROM ' . $this->table() . ' l LEFT JOIN ' . $content . " c ON c.id=l.docid AND c.deleted=0 AND c.content LIKE '%href%' WHERE c.id IS NULL"
            . (count($keep) ? ' AND l.docid NOT IN (' . implode(',', array_map('intval', array_keys($keep))) . ')' : ''));
        $had = array_flip(array_column($this->store->rows('SELECT DISTINCT docid FROM ' . $this->table()), 'docid'));
        do {
            // a few at a time: the texts of a large site do not fit in memory
            $rows = $this->store->rows('SELECT id, content FROM ' . $content . ' WHERE id>' . $last . " AND deleted=0 AND type='document' AND content LIKE '%href%' ORDER BY id LIMIT 100");
            foreach ($rows as $r) {
                $last = (int)$r['id'];
                $found = self::find($r['content'], $own);
                if (count($found) || isset($had[$last])) {
                    $this->save($last, $found, isset($keep[$last]));
                }
                $links += count($found);
                $docs += count($found) ? 1 : 0;
            }
        } while (count($rows) === 100);
        $this->store->saveOptions(array('scan' => time()));
        return array($links, $docs);
    }

    /** the guest posts are read again when their text changed: a link that disappears is noticed at once */
    public function refresh(array $docs)
    {
        $own = $this->own();
        foreach (array_chunk(array_map('intval', $docs), 100) as $some) {
            $changed = $this->store->rows('SELECT c.id FROM ' . $this->store->table('site_content') . ' c LEFT JOIN ' . $this->store->table('guestposts')
                . ' g ON g.docid=c.id WHERE c.id IN (' . implode(',', $some) . ") AND (g.docid IS NULL OR g.texthash<>SHA1(IFNULL(c.content,'')))");
            foreach ($changed as $c) {
                $id = (int)$c['id'];
                $r = $this->store->rows("SELECT content, SHA1(IFNULL(content,'')) AS h FROM " . $this->store->table('site_content') . ' WHERE id=' . $id);
                $this->save($id, self::find($r[0]['content'], $own), true);
                $h = $this->store->quote($r[0]['h']);
                $this->modx->db->query('INSERT INTO ' . $this->store->table('guestposts') . ' SET docid=' . $id . ', texthash=' . $h . ' ON DUPLICATE KEY UPDATE texthash=' . $h);
            }
        }
    }

    /** an article whose text was just changed here; $keep: it is a guest post */
    public function reread($docid, $keep)
    {
        if ($keep) {
            $this->refresh(array($docid));
            return;
        }
        $r = $this->store->rows('SELECT content FROM ' . $this->store->table('site_content') . ' WHERE id=' . (int)$docid);
        $this->save($docid, self::find(count($r) ? $r[0]['content'] : '', $this->own()), false);
    }

    private function save($docid, array $found, $keep)
    {
        $db = $this->modx->db;
        $now = time();
        $docid = (int)$docid;
        $hashes = array("''");
        foreach ($found as $l) {
            $hash = sha1($l['url']);
            $hashes[] = "'" . $hash . "'";
            $set = 'url=' . $this->store->quote($l['url']) . ', host=' . $this->store->quote(substr($l['host'], 0, 190)) . ', label=' . $this->store->quote(mb_substr($l['label'], 0, 180, 'UTF-8'))
                . ', rel=' . $this->store->quote($l['rel']) . ', times=' . (int)$l['times'] . ', present=1, lost=0';
            $db->query('INSERT INTO ' . $this->table() . ' SET docid=' . $docid . ", hash='" . $hash . "', seen=" . $now . ', ' . $set . ' ON DUPLICATE KEY UPDATE ' . $set);
        }
        $gone = ' WHERE docid=' . $docid . ' AND hash NOT IN (' . implode(',', $hashes) . ')';
        $db->query($keep ? 'UPDATE ' . $this->table() . ' SET present=0, lost=' . $now . $gone . ' AND present=1' : 'DELETE FROM ' . $this->table() . $gone);
    }

    /** links by article: docid => list of rows; $docs = only these */
    public function byArticle(?array $docs = null)
    {
        $out = array();
        if ($docs !== null && !count($docs)) {
            return $out;
        }
        foreach ($this->store->rows('SELECT * FROM ' . $this->table() . ($docs !== null ? ' WHERE docid IN (' . implode(',', array_map('intval', $docs)) . ')' : '') . ' ORDER BY docid, id') as $r) {
            $r['id'] = (int)$r['id'];
            $r['present'] = (bool)(int)$r['present'];
            $r['ignored'] = $this->isIgnored($r['host']);
            $out[(int)$r['docid']][] = $r;
        }
        return $out;
    }

    /** the links the client paid for: the ones chosen by the person, or all the ones to sites that are not ignored */
    public static function paid(array $links)
    {
        $chosen = array_filter($links, function ($l) { return $l['status'] === 'paid'; });
        return array_values(count($chosen) ? $chosen : array_filter($links, function ($l) { return $l['status'] === '' && !$l['ignored']; }));
    }

    /** which links of an article are paid: $ids; the others are not. Nothing chosen = the module decides again */
    public function choose($docid, array $ids)
    {
        $ids = array_filter(array_map('intval', $ids));
        $this->modx->db->query('UPDATE ' . $this->table() . ' SET status=' . (count($ids) ? 'IF(id IN (' . implode(',', $ids) . "), 'paid', 'no')" : "''") . ' WHERE docid=' . (int)$docid);
    }

    /** the check left a doubt, other than a missing page or a site that is down: unsure or moved, '' if there is none */
    public static function doubt(array $l)
    {
        if (!$l['present'] || !in_array($l['answer'], array('unsure', 'moved'), true)) {
            return '';
        }
        // until 0.5.0 a site that refused the check was unsure too
        return $l['answer'] === 'unsure' && (int)$l['code'] >= 400 ? ($l['movedto'] !== '' ? 'moved' : '') : $l['answer'];
    }

    /** what the last check found wrong: gone, down, unsure, moved, or '' */
    public static function warning(array $l)
    {
        return $l['present'] && in_array($l['answer'], array('gone', 'down'), true) ? $l['answer'] : self::doubt($l);
    }

    /** a person looked at this warning and found the page all right; if a later check says something else, it does not hold */
    private static function isFine(array $l)
    {
        return $l['fine'] !== '' && $l['fine'] === self::warning($l) . '|' . $l['movedto'];
    }

    /** a doubt that nobody has looked at */
    public static function toLook(array $l)
    {
        return self::doubt($l) !== '' && !self::isFine($l);
    }

    /** page not found or site that does not answer, and nobody has said that it is all right */
    public static function isDead(array $l)
    {
        return in_array(self::warning($l), array('gone', 'down'), true) && !self::isFine($l);
    }

    /** a person looked: these links are all right. Takes off warnings, in all the articles with the same address, and marks. Returns how many */
    public function fine(array $links)
    {
        $n = 0;
        foreach ($links as $l) {
            $new = self::toLook($l) || self::isDead($l);
            if (!$l['present'] || (!$new && !(int)$l['again'])) {
                continue;
            }
            $n++;
            if ($new) {
                $this->modx->db->query('UPDATE ' . $this->table() . ' SET fine=' . $this->store->quote(self::warning($l) . '|' . $l['movedto']) . ' WHERE hash=' . $this->store->quote($l['hash']));
            }
            $this->modx->db->query('UPDATE ' . $this->table() . ' SET again=0 WHERE id=' . (int)$l['id']);
        }
        return $n;
    }

    /** marks the links of one article to check again: the ones with a warning, or all if there is none. Returns how many */
    public function markAgain(array $links)
    {
        $there = array_filter($links, function ($l) { return $l['present']; });
        $some = array_filter($there, function ($l) { return self::toLook($l) || self::isDead($l); });
        $n = 0;
        foreach (count($some) ? $some : $there as $l) {
            if (!(int)$l['again']) {
                $this->modx->db->query('UPDATE ' . $this->table() . ' SET again=' . time() . ' WHERE id=' . (int)$l['id']);
                $n++;
            }
        }
        return $n;
    }

    /** a link that did not open, to check again: marks it, or takes the mark off */
    public function again($docid, $id, $on)
    {
        $this->modx->db->query('UPDATE ' . $this->table() . ' SET again=' . ($on ? time() : 0) . ' WHERE present=1 AND docid=' . (int)$docid . ' AND id=' . (int)$id);
    }

    /** the links that are gone from this article were taken away on purpose */
    public function forget($docid)
    {
        $this->modx->db->query('DELETE FROM ' . $this->table() . ' WHERE present=0 AND docid=' . (int)$docid);
    }

    // ------------------------------------------------------------ sites

    /** ignored sites: host => true */
    public function ignored()
    {
        if ($this->ignored === null) {
            $o = $this->store->options();
            $this->ignored = array_fill_keys(array_filter(explode(' ', isset($o['ignored']) ? $o['ignored'] : self::COMMON)), true);
        }
        return $this->ignored;
    }

    public function isIgnored($host)
    {
        return self::inList($host, $this->ignored());
    }

    public function ignore(array $hosts, $on)
    {
        $list = $this->ignored();
        $n = 0;
        foreach ($hosts as $h) {
            $h = self::host(preg_match('~//~', $h) ? $h : '//' . trim($h));
            if ($h === '' || self::inList($h, $list) === (bool)$on) {
                continue;
            }
            $n++;
            if ($on) {
                $list[$h] = true;
            } else {
                // also when the main domain is the one in the list
                for ($p = $h; strpos($p, '.'); $p = substr($p, strpos($p, '.') + 1)) {
                    unset($list[$p]);
                }
            }
        }
        ksort($list);
        $this->ignored = $list;
        $this->store->saveOptions(array('ignored' => implode(' ', array_keys($list))));
        return $n;
    }
}
