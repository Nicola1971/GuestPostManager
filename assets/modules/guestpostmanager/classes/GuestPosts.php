<?php
/**
 * GuestPosts - the guest posts, what was agreed for each one and what is to do
 *
 * An article is a guest post when its TV says so. The dates agreed with the
 * client are in the table "guestposts"; without them the time to keep the link and
 * the days on the home page are the ones of the configuration.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class GuestPosts
{
    const FOREVER = -1;

    /** what is to do, the most urgent first */
    public static $todo = array('missing', 'offline', 'home_due', 'home_absent', 'nofollow', 'changed', 'dead', 'expired', 'soon');

    private $modx;
    private $store;
    private $links;
    private $cfg;

    /** $cfg: mark_tv, mark_value, list_value, client_tv, home_tvs, home_value, keep_months, list_months, home_days, warn_days */
    public function __construct($modx, GuestStore $store, GuestLinks $links, array $cfg)
    {
        $this->modx = $modx;
        $this->store = $store;
        $this->links = $links;
        $this->cfg = $cfg;
    }

    /** "Name, Name:value" => list of array(name, value); value '' = any value that is not 0 or no */
    public static function positions($text)
    {
        $out = array();
        foreach (explode(',', (string)$text) as $one) {
            $p = preg_split('/[:=]/', $one, 2);
            if (trim($p[0]) !== '') {
                $out[] = array(trim($p[0]), isset($p[1]) ? trim($p[1]) : '');
            }
        }
        return $out;
    }

    /** the values of the TV that this module uses; it never touches the others */
    public function kinds()
    {
        return array_filter(array('post' => $this->cfg['mark_value'], 'list' => $this->cfg['list_value']), 'strlen');
    }

    /** articles with the mark: docid => list of kinds (post, list) */
    public function marked()
    {
        $tv = $this->store->tv($this->cfg['mark_tv']);
        $out = array();
        foreach ($tv ? $this->store->values($tv) : array() as $id => $v) {
            $k = array_keys(array_intersect($this->kinds(), GuestStore::split($v)));
            if (count($k)) {
                $out[$id] = $k;
            }
        }
        return $out;
    }

    /** where the articles are on the home page: docid => names of the TVs */
    public function onHome()
    {
        $out = array();
        foreach (self::positions($this->cfg['home_tvs']) as $p) {
            // a value of its own, Name:value, wins over the common one
            $p[1] = $p[1] !== '' ? $p[1] : $this->cfg['home_value'];
            $tv = $this->store->tv($p[0]);
            foreach ($tv ? $this->store->values($tv, true) : array() as $id => $v) {
                $values = GuestStore::split($v);
                if ($p[1] !== '' ? in_array($p[1], $values, true) : count(array_filter($values, function ($x) { return !in_array(strtolower($x), array('0', 'no', 'false', 'off'), true); }))) {
                    $out[$id][] = $tv['name'];
                }
            }
        }
        return $out;
    }

    public function clients()
    {
        $tv = $this->store->tv($this->cfg['client_tv']);
        return $tv ? array_filter(array_map(function ($v) { return implode(', ', GuestStore::split($v)); }, $this->store->values($tv)), 'strlen') : array();
    }

    public function agreements()
    {
        return array_column($this->store->rows('SELECT * FROM ' . $this->store->table('guestposts')), null, 'docid');
    }

    /** a day some months later; 31 January and one month is the last day of February */
    public static function later($day, $months)
    {
        $d = new DateTime(substr($day, 0, 8) . '01');
        $d->modify(($months < 0 ? '' : '+') . (int)$months . ' months');
        return $d->format('Y-m-') . str_pad((string)min((int)substr($day, 8, 2), (int)$d->format('t')), 2, '0', STR_PAD_LEFT);
    }

    public static function days($day, $days)
    {
        $d = new DateTime($day);
        $d->modify(($days < 0 ? '' : '+') . (int)$days . ' days');
        return $d->format('Y-m-d');
    }

    public static function isDay($v)
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && (int)$m[1] > 1990;
    }

    /** all the guest posts this user can see */
    public function all($today = null)
    {
        $today = $today === null ? date('Y-m-d') : $today;
        $marked = $this->marked();
        if (!count($marked)) {
            return array();
        }
        $ids = array_keys($marked);
        $this->links->refresh($ids);
        $links = $this->links->byArticle($ids);
        $agreed = $this->agreements();
        $home = $this->onHome();
        $clients = $this->clients();
        $out = array();
        foreach (array_chunk($ids, 500) as $some) {
            foreach ($this->store->rows('SELECT c.id, c.pagetitle, c.published, c.deleted, c.publishedon, c.createdon, c.pub_date FROM ' . $this->store->table('site_content') . ' c WHERE c.id IN (' . implode(',', $some) . ')' . $this->store->access()) as $r) {
                $id = (int)$r['id'];
                $a = isset($agreed[$id]) ? $agreed[$id] : null;
                $out[$id] = $this->post($r, $marked[$id], $a, isset($links[$id]) ? $links[$id] : array(), isset($home[$id]) ? $home[$id] : array(), isset($clients[$id]) ? $clients[$id] : '', $today);
                if ($out[$id]['deleted'] && !$out[$id]['running']) {
                    unset($out[$id]); // deleted, and nothing more is due
                }
            }
        }
        krsort($out);
        return $out;
    }

    private function post(array $r, array $kinds, $a, array $links, array $home, $client, $today)
    {
        $published = (int)$r['published'] === 1 && !(int)$r['deleted'];
        // when it went on line; articles created already published in old versions only have the date of creation
        $on = (int)$r['publishedon'] ?: ($published ? (int)$r['createdon'] : 0);
        $p = array(
            'id' => (int)$r['id'], 'title' => trim((string)$r['pagetitle']), 'published' => $published, 'deleted' => (bool)(int)$r['deleted'], 'kinds' => $kinds, 'client' => $client,
            'online' => $on > 86400 ? date('Y-m-d', $on) : '', 'home' => $home, 'links' => $links, 'flags' => array(),
            'closed' => $a && $a['state'] === 'closed', 'agreed' => $a && $a['months'] !== null, 'invoice' => $a ? (string)$a['invoice'] : '', 'note' => $a ? (string)$a['note'] : '', 'price' => $a && isset($a['price']) ? (float)$a['price'] : null,
            'mention' => $a && !empty($a['mention']), 'relok' => $a && !empty($a['relok']), 'ownstart' => $a ? (string)$a['start'] : '', 'ownhomestart' => $a ? (string)$a['homestart'] : '',
        );
        $p['start'] = $p['ownstart'] !== '' ? $p['ownstart'] : $p['online'];
        $p['months'] = $p['agreed'] ? (int)$a['months'] : (int)$this->cfg[in_array('post', $kinds, true) ? 'keep_months' : 'list_months'];
        $p['until'] = $p['start'] === '' || $p['months'] < 0 ? '' : self::later($p['start'], $p['months']);
        $p['homeagreed'] = $a && $a['homedays'] !== null;
        $p['homedays'] = $p['homeagreed'] ? (int)$a['homedays'] : (count($home) || in_array('post', $kinds, true) ? (int)$this->cfg['home_days'] : 0);
        $p['homestart'] = $p['ownhomestart'] !== '' ? $p['ownhomestart'] : $p['start'];
        $p['homeuntil'] = $p['homestart'] !== '' && $p['homedays'] > 0 ? self::days($p['homestart'], $p['homedays']) : '';

        $paid = GuestLinks::paid($links);
        $there = array_filter($paid, function ($l) { return $l['present']; });
        $hosts = array_column(array_filter($links, function ($l) { return $l['present']; }), 'host');
        $lost = array_filter($paid, function ($l) { return !$l['present']; });
        $gone = array_filter($lost, function ($l) use ($hosts) { return !in_array($l['host'], $hosts, true); });
        $p['paid'] = $paid;
        $p['nolink'] = !count($paid);
        $p['draft'] = !$published && $p['start'] === '';

        $f = array();
        if (!$p['closed'] && !$p['draft']) {
            $running = $p['until'] === '' || $p['until'] >= $today;
            if ($running) {
                if ($p['mention']) {
                    // a brand mention: no link is due
                } elseif (count($gone) || $p['nolink']) {
                    $f[] = 'missing';
                } elseif (count($lost)) {
                    $f[] = 'changed';
                }
                if ($this->cfg['dofollow'] && !$p['mention'] && !$p['relok'] && count(array_filter(array_column($there, 'rel')))) {
                    $f[] = 'nofollow';
                }
                if (!$published && $p['start'] <= $today) {
                    $f[] = 'offline';
                }
                if ($p['until'] !== '' && $p['until'] <= self::days($today, (int)$this->cfg['warn_days'])) {
                    $f[] = 'soon';
                }
            } elseif ($published && (count($there) || $p['mention'])) {
                $f[] = 'expired';
            }
        }
        if (!$p['closed'] && !$p['draft'] && count(array_filter($there, function ($l) { return in_array($l['answer'], array('gone', 'down'), true); }))) {
            $f[] = 'dead';
        }
        // the days on the home page have their own end, also when the rest is closed
        if (count($home)) {
            if (($p['homeuntil'] !== '' && $p['homeuntil'] < $today) || ($p['homeagreed'] && $p['homedays'] === 0)) {
                $f[] = 'home_due';
            }
        } elseif ($published && !$p['closed'] && $p['homeuntil'] !== '' && $p['homestart'] <= $today && $p['homeuntil'] > $today && count(self::positions($this->cfg['home_tvs']))) {
            $f[] = 'home_absent';
        }
        $p['flags'] = array_values(array_intersect(self::$todo, $f));
        $p['running'] = !$p['closed'] && !$p['draft'] && ($p['until'] === '' || $p['until'] >= $today);
        return $p;
    }

    /** is the post in this state of the list? */
    public static function is(array $p, $state)
    {
        switch ($state) {
            case 'all': return true;
            case 'todo': return count($p['flags']) > 0;
            case 'home': return count($p['home']) > 0;
            case 'closed': return $p['closed'];
            case 'mention': return $p['mention'];
            case 'running': return $p['running'];
            case 'look': return !$p['closed'] && !$p['draft'] && count(array_filter($p['paid'], array('GuestLinks', 'toLook'))) > 0;
            case 'again': return count(array_filter($p['paid'], function ($l) { return $l['present'] && (int)$l['again']; })) > 0;
            case 'noclient': return $p['client'] === '';
            case 'gone': return count(array_intersect(array('missing', 'offline', 'changed'), $p['flags'])) > 0;
            case 'homedo': return count(array_intersect(array('home_due', 'home_absent'), $p['flags'])) > 0;
        }
        return in_array($state, $p['flags'], true);
    }

    /** saves what was agreed for an article: only the given columns */
    public function save($docid, array $values, $user)
    {
        $set = array('editedon=' . time(), 'editedby=' . (int)$user);
        foreach (array('state', 'start', 'months', 'homestart', 'homedays', 'invoice', 'price', 'note', 'mention', 'relok') as $k) {
            if (array_key_exists($k, $values)) {
                $set[] = $k . '=' . $this->store->quote($values[$k]);
            }
        }
        $set = implode(', ', $set);
        $this->modx->db->query('INSERT INTO ' . $this->store->table('guestposts') . ' SET docid=' . (int)$docid . ', ' . $set . ' ON DUPLICATE KEY UPDATE ' . $set);
    }
}
