<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// what the buttons do; always ends with a redirect
$gpBack = $gpHere;
$gpFail = !isset($_POST['gp_token']) || !is_string($_POST['gp_token']) || !hash_equals($gpToken, $_POST['gp_token']) ? 'invalid_request' : ($gpCanEdit ? '' : 'no_permission');
if ($gpFail !== '') {
    $_SESSION['guestpostmanager_messages'] = array(array('alert', gp_h($gpLang[$gpFail])));
    gp_redirect($gpBack);
}
$gpPost = function ($k) {
    return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
};
/** whole number between two limits, null if it is not */
$gpNumber = function ($v, $min, $max) {
    return preg_match('/^-?\d{1,6}$/', $v) && (int)$v >= $min && (int)$v <= $max ? (int)$v : null;
};
$msg = array();
$changed = false;
$gpDocs = $gpStore->visible(array_filter((array)(isset($_POST['gp_sel']) ? $_POST['gp_sel'] : array()), 'is_string'));
/** writes the client in an article: true, false (nothing to change) or null (the template has no such TV) */
$gpClient = function ($doc, $name) use ($gpStore, $gpClientTv) {
    if (!$gpClientTv || !count($gpStore->having($gpClientTv, array($doc)))) {
        return null;
    }
    return $gpStore->saveValue($gpClientTv, $doc, $name);
};

/** links of some articles: docid => array(links). Those of the client, or in "Find" all the ones shown */
$gpChosen = function (array $docs) use ($gpTab, $gpPosts, $gpLinks) {
    $out = array();
    if ($gpTab === 'links') {
        foreach ($gpLinks->byArticle($docs) as $d => $list) {
            $out[$d] = array(array_filter($list, function ($l) { return $l['present'] && !$l['ignored']; }));
        }
        return $out;
    }
    foreach (array_intersect_key($gpPosts->all(), array_flip($docs)) as $d => $p) {
        $out[$d] = array($p['paid']);
    }
    return $out;
};

if ($gpDo === 'scan') {
    @set_time_limit(300);
    $gpBack = $gpUrl . '&gp_tab=links&gp_state=new';
    list($n, $docs) = $gpLinks->scan($gpPosts->marked());
    $msg[] = array('success', gp_h(gp_ph($gpLang['done_scan'], array('n' => $n, 'docs' => $docs))));
} elseif (in_array($gpDo, array('ignore', 'watch'), true)) {
    $hosts = array_filter((array)(isset($_POST['gp_host']) ? $_POST['gp_host'] : array()), 'is_string');
    if ($gpPost('gp_add') !== '') {
        $hosts = array_merge($hosts, preg_split('/[\s,;]+/', $gpPost('gp_add')));
    }
    $n = $gpLinks->ignore($hosts, $gpDo === 'ignore');
    $msg[] = $n ? array('success', gp_h(gp_ph($gpLang['done_' . $gpDo], array('n' => $n, 'site' => implode(', ', array_slice($hosts, 0, 5)))))) : array('alert', gp_h($gpLang['nothing_changed']));
} elseif (in_array($gpDo, array('mark_post', 'mark_list', 'unmark'), true)) {
    $kinds = $gpPosts->kinds();
    $add = $gpDo === 'unmark' ? array() : array_values(array_intersect_key($kinds, array($gpDo === 'mark_post' ? 'post' : 'list' => 1)));
    $with = $gpMarkTv ? $gpStore->having($gpMarkTv, $gpDocs) : array();
    $done = array('ok' => 0, 'same' => 0, 'full' => 0, 'notv' => 0);
    foreach ($gpDocs as $d) {
        $r = !isset($with[$d]) ? 'notv' : ($gpDo !== 'unmark' && !count($add) ? 'same' : $gpStore->changeValues($gpMarkTv, $d, $add, $gpDo === 'unmark' ? array_values($kinds) : array()));
        $done[$r]++;
        if ($gpDo !== 'unmark' && in_array($r, array('ok', 'same'), true)) {
            $gpPosts->save($d, array('state' => ''), $gpUser);
        } elseif ($gpDo === 'unmark' && $r === 'ok') {
            // it goes with the others set aside in "Find", not among the ones to look at
            $gpPosts->save($d, array('state' => 'no'), $gpUser);
        }
    }
    $changed = $done['ok'] > 0;
    if ($done['ok']) {
        $msg[] = array('success', gp_h(gp_ph($gpLang['done_' . $gpDo], array('n' => $done['ok']))));
    }
    foreach (array('full', 'notv') as $k) {
        if ($done[$k]) {
            $msg[] = array('alert', gp_h(gp_ph($gpLang['mark_' . $k], array('n' => $done[$k], 'tv' => $gpCfg['mark_tv']))));
        }
    }
    if (!$done['ok'] && !count($msg)) {
        $msg[] = array('alert', gp_h($gpLang['nothing_changed']));
    }
} elseif (in_array($gpDo, array('no', 'maybe'), true)) {
    // "not a guest post": the article leaves the list of the ones to look at
    foreach ($gpDocs as $d) {
        $gpPosts->save($d, array('state' => $gpDo === 'no' ? 'no' : ''), $gpUser);
    }
    $msg[] = count($gpDocs) ? array('success', gp_h(gp_ph($gpLang['done_' . $gpDo], array('n' => count($gpDocs))))) : array('alert', gp_h($gpLang['nothing_changed']));
} elseif (in_array($gpDo, array('close', 'reopen', 'set_client', 'set_months', 'extend'), true)) {
    $all = $gpPosts->all();
    $v = $gpPost('gp_value');
    $done = $notv = 0;
    $n = $gpDo === 'extend' ? $gpNumber($v, 1, 600) : ($gpDo === 'set_months' ? $gpNumber($v, -1, 600) : 0);
    foreach ($n === null ? array() : $gpDocs as $d) {
        if (!isset($all[$d])) {
            continue;
        }
        if ($gpDo === 'close') {
            $gpPosts->save($d, array('state' => 'closed'), $gpUser);
        } elseif ($gpDo === 'reopen') {
            $gpPosts->save($d, array('state' => ''), $gpUser);
        } elseif ($gpDo === 'set_months') {
            $gpPosts->save($d, array('months' => $n), $gpUser);
        } elseif ($gpDo === 'extend') {
            if ($all[$d]['months'] < 0) {
                continue; // without an end already
            }
            $gpPosts->save($d, array('months' => $all[$d]['months'] + $n, 'state' => ''), $gpUser);
        } else {
            $r = $gpClient($d, $v);
            if ($r === null) {
                $notv++;
                continue;
            }
            $changed = $changed || $r;
        }
        $done++;
    }
    if ($n === null) {
        $msg[] = array('alert', gp_h($gpLang['bad_months']));
    } elseif ($done) {
        $msg[] = array('success', gp_h(gp_ph($gpLang['done_' . $gpDo], array('n' => $done, 'value' => $gpDo === 'set_client' ? $v : gp_months($n, $gpLang)))));
    }
    if ($notv) {
        $msg[] = array('alert', gp_h(gp_ph($gpLang['mark_notv'], array('n' => $notv, 'tv' => $gpCfg['client_tv']))));
    } elseif (!$done && !count($msg)) {
        $msg[] = array('alert', gp_h($gpLang['nothing_changed']));
    }
} elseif ($gpTab === 'links' && preg_match('/^export_(xlsx|csv|pdf)$/', $gpDo, $m) && in_array($m[1], GuestExport::formats(), true)) {
    require_once $gpPath . 'classes/GuestPdf.php';
    @set_time_limit(300);
    include $gpPath . 'includes/found.php';
    $gpKeys = array_values(array_intersect(array_keys(GuestExport::linkColumns($gpLang)), (array)(isset($_POST['gp_cols']) ? $_POST['gp_cols'] : array())));
    $gpRows = array();
    foreach (count($gpDocs) ? array_intersect_key($gpShown, array_flip($gpDocs)) : $gpShown as $a) {
        // looking for one site, or for the links to check again, the other links of the article are left out
        $some = array_filter($a['links'], function ($l) use ($gpSite, $gpF) { return ($gpSite === '' || GuestLinks::inList($l['host'], array($gpSite => true))) && ($gpF['state'] !== 'again' || (int)$l['again']); });
        foreach (count($some) ? $some : $a['links'] as $l) {
            $gpRows[] = array($a, $l);
        }
    }
    if (count($gpRows) && count($gpKeys)) {
        $gpStore->saveOptions(array('exportlinks_' . $gpUser => implode(' ', $gpKeys)));
        $gpExport = new GuestExport($modx, $gpLang);
        $gpExport->sendLinks($gpRows, $gpKeys, $m[1], $gpF['q'] !== '' ? 'Links ' . $gpF['q'] : 'Links', array_values(array_filter(array($gpLang['s_links_' . $gpF['state']] . ': ' . count(array_unique(array_map(function ($r) { return $r[0]['id']; }, $gpRows))), $gpSections->text($gpLang), $gpF['q'] !== '' ? $gpLang['f_search'] . ': ' . $gpF['q'] : ''), 'strlen')));
    }
    $msg[] = array('alert', gp_h($gpLang[count($gpRows) ? 'export_nocols' : 'nothing']));
} elseif (preg_match('/^(export|client)_(xlsx|csv|pdf)$/', $gpDo, $m) && in_array($m[2], GuestExport::formats(), true)) {
    require_once $gpPath . 'classes/GuestPdf.php';
    @set_time_limit(300);
    include $gpPath . 'includes/list.php';
    if ($m[1] === 'client') {
        $gpName = $gpPost('gp_client');
        $gpKeys = GuestExport::forClient();
        // the posts on the site, also the closed ones; not the drafts
        $gpRows = array_filter($gpPart, function ($p) use ($gpName, $gpPeriod) { return $gpPeriod->has($p['start']) && !$p['draft'] && !$p['deleted'] && gp_plain($p['client']) === gp_plain($gpName) && $p['client'] !== ''; });
        $gpRows = gp_sort($gpRows, 'asc', function ($p) { return $p['start']; });
        $gpLines = array($gpLang['h_client'] . ': ' . $gpName, $gpLang['shown'] . ': ' . count($gpRows));
        if ($gpPeriod->on()) {
            $gpLines[] = $gpLang['period'] . ': ' . $gpPeriod->text($gpLang);
        }
        $gpFile = $gpName;
    } else {
        $gpKeys = array_values(array_intersect(array_keys(GuestExport::columns($gpLang)), (array)(isset($_POST['gp_cols']) ? $_POST['gp_cols'] : array())));
        $gpRows = count($gpDocs) ? array_intersect_key($gpPart, array_flip($gpDocs)) : $gpShown;
        // selected rows in the order of the list
        $gpRows = array_replace(array_intersect_key($gpShown, $gpRows), $gpRows);
        $gpLines = array_filter(array($gpLang['s_posts_' . $gpF['state']] . ': ' . count($gpRows), $gpSections->text($gpLang), $gpF['q'] !== '' ? $gpLang['f_search'] . ': ' . $gpF['q'] : ''), 'strlen');
        $gpFile = 'Guest post';
        if (count($gpKeys)) {
            $gpStore->saveOptions(array('export_' . $gpUser => implode(' ', $gpKeys)));
        }
    }
    if (count($gpRows) && count($gpKeys)) {
        $gpExport = new GuestExport($modx, $gpLang);
        $gpExport->send($gpRows, $gpKeys, $m[2], $gpFile, array_values($gpLines), $m[1] === 'client');
    }
    $msg[] = array('alert', gp_h($gpLang[count($gpRows) ? 'export_nocols' : 'nothing']));
} elseif ($gpDo === 'check') {
    // a few addresses at a time; the page asks again until nothing is left
    if ($gpTab === 'links') {
        // the articles of the list, which are not guest posts
        include $gpPath . 'includes/found.php';
        $gpItems = in_array($gpF['state'], array('no', 'again'), true) ? array_map(function ($a) { return array('closed' => false, 'deleted' => false, 'paid' => $a['links']); }, $gpShown) : array();
    } else {
        $gpItems = $gpPosts->all();
    }
    if (isset($_POST['gp_sel'])) {
        // only the selected articles, also with the agreement closed
        $gpItems = array_map(function ($p) { return array('closed' => false, 'deleted' => false, 'paid' => $p[0]); }, $gpChosen($gpDocs));
    }
    $since = $gpNumber($gpPost('gp_since'), 0, 999999) === null ? min((int)$gpPost('gp_since'), time()) : time();
    list($urls, $left) = GuestCheck::next($gpItems, $since);
    if (count($urls)) {
        // the other pages of the manager must not wait
        session_write_close();
        $gpCheck = new GuestCheck($modx, $gpStore);
        $gpCheck->save(GuestCheck::ask($urls));
    }
    gp_end_buffers();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(array('done' => count($urls), 'left' => $left));
    exit;
} elseif (in_array($gpDo, array('fine', 'again'), true)) {
    $n = 0;
    foreach ($gpChosen($gpDocs) as $p) {
        $n += $gpDo === 'fine' ? $gpLinks->fine($p[0]) : $gpLinks->markAgain($p[0]);
    }
    $msg[] = $n ? array('success', gp_h(gp_ph($gpLang['done_' . $gpDo], array('n' => $n)))) : array('alert', gp_h($gpLang['nothing_' . $gpDo]));
} elseif ($gpDo === 'remove') {
    // first the preview, nothing changes yet
    $_SESSION['guestpostmanager_remove'] = array('docs' => $gpDocs, 'link' => 0);
    $gpBack .= count($gpDocs) ? '&gp_remove=1' : '';
} elseif ($gpTab === 'links' && preg_match('/^remove:(\d+):(\d+)$/', $gpDo, $m)) {
    // only one link of an article
    $gpOne = $gpStore->visible(array($m[1]));
    $_SESSION['guestpostmanager_remove'] = array('docs' => $gpOne, 'link' => (int)$m[2]);
    $gpBack .= count($gpOne) ? '&gp_remove=1' : '';
} elseif ($gpDo === 'remove_do') {
    @set_time_limit(300);
    unset($_SESSION['guestpostmanager_remove']);
    $hashes = array();
    foreach (isset($_POST['gp_hash']) && is_array($_POST['gp_hash']) ? $_POST['gp_hash'] : array() as $d => $h) {
        if (is_string($h)) {
            $hashes[(int)$d] = $h;
        }
    }
    $picks = array();
    foreach (isset($_POST['gp_pick']) && is_array($_POST['gp_pick']) ? $_POST['gp_pick'] : array() as $d => $some) {
        $picks[(int)$d] = array_filter((array)$some, 'is_string');
    }
    $r = $gpRemove->run(array_intersect_key($hashes, array_flip($gpStore->visible(array_keys($hashes)))), $picks, $gpUser);
    $changed = $r[1] > 0;
    if ($r[1]) {
        $msg[] = array('success', gp_h(gp_ph($gpLang['done_remove'], array('n' => $r[0], 'docs' => $r[1]))));
    }
    if (!array_sum($r)) {
        $msg[] = array('alert', gp_h($gpLang['nothing_changed']));
    } elseif ($r[2] + $r[3]) {
        $msg[] = array('alert', gp_h(gp_ph($gpLang['rm_changed'], array('n' => $r[2] + $r[3]))));
    }
} elseif ($gpDo === 'undo') {
    @set_time_limit(300);
    $r = $gpRemove->undo((int)$gpPost('gp_when'), (int)$gpPost('gp_undo'), $gpUser);
    $changed = $r[0] + $r[1] > 0;
    foreach (array('success', 'warning', 'alert') as $i => $k) {
        if ($r[$i]) {
            $msg[] = array($k, gp_h(gp_ph($gpLang['undone_' . $i], array('n' => $r[$i]))));
        }
    }
    if (!array_sum($r)) {
        $msg[] = array('alert', gp_h($gpLang['nothing_changed']));
    }
} elseif (preg_match('/^mention:(\d+)$/', $gpDo, $m)) {
    $all = $gpPosts->all();
    if (isset($all[(int)$m[1]])) {
        $gpPosts->save((int)$m[1], array('mention' => 1), $gpUser);
        $msg[] = array('success', gp_h(gp_ph($gpLang['done_mention'], array('title' => $all[(int)$m[1]]['title']))));
    } else {
        $msg[] = array('alert', gp_h($gpLang['not_marked']));
    }
} elseif (preg_match('/^(again|checked):(\d+):(\d+)$/', $gpDo, $m)) {
    if (count($gpStore->visible(array($m[2])))) {
        $gpLinks->again((int)$m[2], (int)$m[3], $m[1] === 'again');
        // back to the same line of the list
        $gpBack .= '#gpLink' . (int)$m[3];
    }
} elseif ($gpDo === 'mail_test') {
    $gpMail = new GuestMail($modx, $gpStore, $gpCfg, $gpLang);
    $r = $gpMail->test();
    $msg[] = array($r === '' ? 'success' : 'alert', gp_h($r === '' ? gp_ph($gpLang['mail_sent'], array('to' => $gpCfg['mail_to'])) : gp_ph($gpLang['mail_failed'], array('why' => $r))));
} elseif ($gpDo === 'save') {
    $d = (int)$gpPost('gp_doc');
    $all = $gpPosts->all();
    $months = $gpNumber($gpPost('gp_months'), -1, 600);
    $home = $gpPost('gp_homedays') === '' ? null : $gpNumber($gpPost('gp_homedays'), 0, 3650);
    $bad = '';
    foreach (array('gp_start', 'gp_homestart') as $k) {
        if ($gpPost($k) !== '' && !GuestPosts::isDay($gpPost($k))) {
            $bad = 'bad_date';
        }
    }
    if ($gpPost('gp_forever') === '1') {
        $months = GuestPosts::FOREVER;
    }
    if ($months === null || ($home === null && $gpPost('gp_homedays') !== '')) {
        $bad = 'bad_months';
    }
    $price = gp_price($gpPost('gp_price'));
    if ($price === false) {
        $bad = 'bad_price';
    }
    if (!isset($all[$d]) || $bad !== '') {
        $msg[] = array('alert', gp_h($gpLang[isset($all[$d]) ? $bad : 'not_marked']));
        $gpBack .= isset($all[$d]) ? '&gp_edit=' . $d : '';
    } else {
        $day = function ($k, $usual) use ($gpPost) {
            // the date of the article is not copied: if it changes, the deadline follows it
            return $gpPost($k) === '' || $gpPost($k) === $usual ? null : $gpPost($k);
        };
        $start = $day('gp_start', $all[$d]['online']);
        $gpPosts->save($d, array(
            'start' => $start, 'months' => $months, 'homestart' => $day('gp_homestart', $start === null ? $all[$d]['online'] : $start), 'homedays' => $home,
            'invoice' => mb_substr($gpPost('gp_invoice'), 0, 180, 'UTF-8'), 'price' => $price, 'note' => mb_substr($gpPost('gp_note'), 0, 5000, 'UTF-8'), 'state' => $gpPost('gp_closed') === '1' ? 'closed' : '',
            'mention' => $gpPost('gp_mention') === '1' ? 1 : 0,
        ) + ($gpPost('gp_relok_shown') === '1' ? array('relok' => $gpPost('gp_relok') === '1' ? 1 : 0) : array()), $gpUser);
        if (isset($_POST['gp_client']) && $gpClientTv && $gpPost('gp_client') !== $gpPost('gp_client_was')) {
            $r = $gpClient($d, $gpPost('gp_client'));
            $changed = (bool)$r;
            if ($r === null) {
                $msg[] = array('alert', gp_h(gp_ph($gpLang['mark_notv'], array('n' => 1, 'tv' => $gpCfg['client_tv']))));
            }
        }
        if (isset($_POST['gp_links_shown'])) {
            $was = array_filter(explode(',', $gpPost('gp_links_shown')), 'strlen');
            $now = array_values(array_filter((array)(isset($_POST['gp_link']) ? $_POST['gp_link'] : array()), 'is_string'));
            sort($was);
            sort($now);
            // untouched: the module goes on deciding by itself
            if ($was !== $now) {
                $gpLinks->choose($d, $now);
            }
        }
        if ($gpPost('gp_forget') === '1') {
            $gpLinks->forget($d);
        }
        array_unshift($msg, array('success', gp_h(gp_ph($gpLang['saved'], array('title' => $all[$d]['title'])))));
    }
}
if ($changed) {
    // the TVs can be shown on the pages
    $modx->clearCache('full');
}
$_SESSION['guestpostmanager_messages'] = $msg;
gp_redirect($gpBack);
