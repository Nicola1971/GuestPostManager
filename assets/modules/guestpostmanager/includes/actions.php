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
            'invoice' => mb_substr($gpPost('gp_invoice'), 0, 180, 'UTF-8'), 'note' => mb_substr($gpPost('gp_note'), 0, 5000, 'UTF-8'), 'state' => $gpPost('gp_closed') === '1' ? 'closed' : '',
        ), $gpUser);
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
