<?php
/**
 * GuestPostManager 0.2.0 for Evolution CMS 1.4.x, 3.1 and 3.5 (PHP 7.4 or later)
 *
 * Included by the module code (install/assets/modules/GuestPostManager.tpl)
 * inside evalModule(): the module properties are local variables.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}
if (!isset($modx) || !is_object($modx)) {
    $modx = function_exists('evo') ? evo() : evolutionCMS();
}
$gpPath = rtrim(str_replace('\\', '/', MODX_BASE_PATH), '/') . '/assets/modules/guestpostmanager/';
require_once $gpPath . 'includes/functions.php';
foreach (array('GuestStore', 'GuestLinks', 'GuestPosts', 'GuestSections', 'GuestExport', 'GuestCheck', 'GuestRemove') as $gpClass) {
    require_once $gpPath . 'classes/' . $gpClass . '.php';
}

$gpVersion = '0.2.0';
$gpModuleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$gpLang = gp_load_lang($gpPath . 'lang/', gp_cfg($modx, 'manager_language', 'english'));
$gpUrl = 'index.php?a=112&id=' . $gpModuleId;
// Evo 3.5.8+: every request to a=112 (GET too) must carry the manager CSRF token
if (defined('EVO_CORE_PATH') && function_exists('csrf_token') && csrf_token()) {
    $gpUrl .= '&_token=' . rawurlencode(csrf_token());
}
$gpPlain = $gpUrl;
// module configuration; an empty field is a choice, a missing one is the usual value
$gpCfg = array(
    'mark_tv' => isset($guest_tv) && trim($guest_tv) !== '' ? trim($guest_tv) : 'GuestTv',
    'mark_value' => isset($mark_value) && trim($mark_value) !== '' ? trim($mark_value) : 'guestpost',
    'list_value' => isset($list_value) ? trim($list_value) : '',
    'client_tv' => isset($client_tv) ? trim($client_tv) : '',
    // any of them counts as being on the home page
    'home_tvs' => (isset($home_tv1) ? trim($home_tv1) : '') . ',' . (isset($home_tv2) ? trim($home_tv2) : ''),
    'home_value' => isset($home_value) ? trim($home_value) : '',
    'keep_months' => isset($keep_months) && is_numeric($keep_months) ? max(-1, (int)$keep_months) : 36,
    'list_months' => isset($list_months) && is_numeric($list_months) ? max(-1, (int)$list_months) : 12,
    'home_days' => isset($home_days) && is_numeric($home_days) ? max(0, (int)$home_days) : 30,
    'warn_days' => isset($warn_days) && is_numeric($warn_days) ? max(0, (int)$warn_days) : 30,
);
$gpPer = isset($per_page) && (int)$per_page > 0 ? (int)$per_page : 50;
$gpCanEdit = $modx->hasPermission('edit_document') && $modx->hasPermission('save_document');

$gpStore = new GuestStore($modx);
$gpStore->install();
$gpLinks = new GuestLinks($modx, $gpStore);
$gpPosts = new GuestPosts($modx, $gpStore, $gpLinks, $gpCfg);
$gpRemove = new GuestRemove($modx, $gpStore, $gpLinks, $gpPosts);
$gpOpt = $gpStore->options();
$gpMarkTv = $gpStore->tv($gpCfg['mark_tv']);
$gpClientTv = $gpStore->tv($gpCfg['client_tv']);
$gpUser = (int)$modx->getLoginUserID('mgr');
$gpGet = function ($k, $default = '') {
    return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : $default;
};

$gpMessages = isset($_SESSION['guestpostmanager_messages']) ? (array)$_SESSION['guestpostmanager_messages'] : array();
unset($_SESSION['guestpostmanager_messages']);
if (empty($_SESSION['guestpostmanager_token'])) {
    $_SESSION['guestpostmanager_token'] = gp_random(16);
}
$gpToken = $_SESSION['guestpostmanager_token'];
// the 1.4 installer does not read @icon
if ($gpModuleId > 0) {
    $modx->db->query('UPDATE ' . $gpStore->table('site_modules') . " SET icon='fa fa-handshake-o' WHERE icon='' AND id=" . $gpModuleId);
}

// ------------------------------------------------------------------ tab and filters
$gpTabs = array('posts', 'links', 'sites', 'clients', 'help');
$gpStates = array(
    'posts' => array('todo', 'gone', 'dead', 'homedo', 'expired', 'soon', 'running', 'home', 'noagreed', 'noclient', 'closed', 'all'),
    'links' => array('new', 'marked', 'no', 'all'),
    'sites' => array('seen', 'ignored', 'all'),
);
$gpColumns = array('posts' => 'id|title|client|online|until|home', 'links' => 'id|title|online|links', 'sites' => 'host|articles', 'clients' => 'client|posts|next');
$gpViewKey = 'view_' . $gpUser;
$gpView = isset($gpOpt[$gpViewKey]) ? json_decode($gpOpt[$gpViewKey], true) : null;
$gpView = is_array($gpView) ? $gpView : array();
$gpTab = in_array($gpGet('gp_tab'), $gpTabs, true) ? $gpGet('gp_tab') : 'posts';
// what this user was looking at the last time comes back when a tab is opened without filters
$gpAsked = array_filter(array_keys($_GET), function ($k) { return strpos((string)$k, 'gp_') === 0; });
$gpRestored = false;
if (empty($_POST) && !count(array_diff($gpAsked, array('gp_tab', 'gp_sec', 'gp_yf', 'gp_yt')))) {
    if (isset($gpView[$gpTab]) && is_array($gpView[$gpTab])) {
        $_GET += $gpView[$gpTab];
        $gpRestored = true;
    }
    if (!count(array_diff($gpAsked, array('gp_tab'))) && isset($gpView['part']) && is_array($gpView['part'])) {
        $_GET += $gpView['part'];
        $gpRestored = true;
    }
}
$gpHasStates = isset($gpStates[$gpTab]);
$gpF = array(
    'state' => $gpHasStates ? (in_array($gpGet('gp_state'), $gpStates[$gpTab], true) ? $gpGet('gp_state') : $gpStates[$gpTab][0]) : '',
    'q' => mb_substr($gpGet('gp_q'), 0, 200, 'UTF-8'),
    'sort' => isset($gpColumns[$gpTab]) && preg_match('/^(' . $gpColumns[$gpTab] . ')-(asc|desc)$/', $gpGet('gp_sort')) ? $gpGet('gp_sort') : '',
    'page' => max(1, (int)$gpGet('gp_page', '1')),
);
$gpSort = explode('-', $gpF['sort']) + array('', '');
// the part of the site to work on is in every address of the module, so it holds in all the lists
$gpSections = new GuestSections($modx, $gpStore);
$gpSections->choose(isset($_GET['gp_sec']) ? $_GET['gp_sec'] : '', $gpGet('gp_yf'), $gpGet('gp_yt'));
$gpUrl .= $gpSections->query();
$gpList = $gpUrl . '&gp_tab=' . $gpTab . ($gpHasStates ? '&gp_state=' . $gpF['state'] : '') . '&gp_q=' . rawurlencode($gpF['q']);
$gpSortUrl = $gpList;
$gpList .= '&gp_sort=' . $gpF['sort'];
$gpHere = $gpList . '&gp_page=' . $gpF['page'];
if (empty($_POST) && isset($gpColumns[$gpTab]) && !isset($_GET['gp_edit']) && !isset($_GET['gp_remove'])) {
    $gpNew = isset($_GET['gp_clear']) ? array() : $gpView;
    parse_str(ltrim($gpSections->query(), '&'), $gpNew['part']);
    $gpNew[$gpTab] = array_filter(array('gp_state' => $gpF['state'], 'gp_q' => $gpF['q'], 'gp_sort' => $gpF['sort']), 'strlen');
    $gpNew = (string)json_encode($gpNew);
    if (!isset($gpOpt[$gpViewKey]) || $gpOpt[$gpViewKey] !== $gpNew) {
        $gpStore->saveOptions(array($gpViewKey => $gpNew));
    }
}

// ------------------------------------------------------------------ actions (POST)
$gpDo = isset($_POST['gp_do']) && is_string($_POST['gp_do']) ? $_POST['gp_do'] : '';
if ($gpDo !== '') {
    include $gpPath . 'includes/actions.php';
}

// ------------------------------------------------------------------ page
if (!$gpMarkTv) {
    $gpMessages[] = array('alert', gp_h(gp_ph($gpLang['no_mark_tv'], array('tv' => $gpCfg['mark_tv']))));
}
if ($gpCfg['client_tv'] !== '' && !$gpClientTv) {
    $gpMessages[] = array('warning', gp_h(gp_ph($gpLang['no_client_tv'], array('tv' => $gpCfg['client_tv']))));
}
$gpNoHome = array();
foreach (GuestPosts::positions($gpCfg['home_tvs']) as $p) {
    if (!$gpStore->tv($p[0])) {
        $gpNoHome[] = $p[0];
    }
}
if (count($gpNoHome)) {
    $gpMessages[] = array('warning', gp_h(gp_ph($gpLang['no_home_tv'], array('tv' => implode(', ', $gpNoHome)))));
}
$gpScan = isset($gpOpt['scan']) ? (int)$gpOpt['scan'] : 0;
$gpEdit = null;
if (isset($_GET['gp_edit']) && $gpCanEdit) {
    $gpAll = $gpPosts->all();
    $gpEdit = isset($gpAll[(int)$gpGet('gp_edit')]) ? $gpAll[(int)$gpGet('gp_edit')] : null;
    if (!$gpEdit) {
        $gpMessages[] = array('alert', gp_h($gpLang['not_marked']));
    }
}
// the line that says which filters are on
$gpOnLine = function () use ($gpTab, $gpF, $gpStates, $gpSections, $gpRestored, $gpPlain, $gpLang) {
    $says = array_filter(array(isset($gpStates[$gpTab]) && $gpF['state'] !== $gpStates[$gpTab][0] ? $gpLang['s_' . $gpTab . '_' . $gpF['state']] : '', $gpSections->text($gpLang), $gpF['q'] !== '' ? '"' . $gpF['q'] . '"' : ''), 'strlen');
    return !count($says) ? '' : '<span id="gpOn"' . ($gpRestored ? ' class="gp-on"' : '') . '>' . gp_h(gp_ph($gpLang[$gpRestored ? 'on_back' : 'on_now'], array('what' => implode(' + ', $says))))
        . ' <a id="gpClear" href="' . gp_h($gpPlain . '&gp_tab=' . $gpTab . '&gp_clear=1') . '">' . gp_h($gpLang['on_clear']) . '</a></span>';
};
$gpHidden = function (array $more) use ($gpPlain) {
    parse_str((string)parse_url($gpPlain, PHP_URL_QUERY), $q);
    foreach ($more + $q as $k => $v) { ?><input type="hidden" name="<?= gp_h($k) ?>" value="<?= gp_h($v) ?>" /><?php }
};
ob_start();
include $gpPath . 'includes/' . ($gpEdit ? 'edit' : (isset($_GET['gp_remove']) && $gpCanEdit ? 'remove' : (in_array($gpTab, array('links', 'sites'), true) && !$gpScan ? 'first' : $gpTab))) . '.view.php';
$gpBody = ob_get_clean();

return gp_page($modx, $gpLang, $gpBody, $gpMessages, $gpVersion, $gpUrl, $gpTab);
