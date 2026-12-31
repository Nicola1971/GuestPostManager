<?php
/**
 * GuestPostManager - helper functions
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
// also used by the plugin, on the site
if (!defined('MODX_BASE_PATH')) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

function gp_h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gp_cfg($modx, $key, $default = '')
{
    if (method_exists($modx, 'getConfig')) {
        $v = $modx->getConfig($key);
        if ($v !== null && $v !== false) {
            return $v;
        }
    }
    return isset($modx->config[$key]) ? $modx->config[$key] : $default;
}

/**
 * Language strings: english as base, the manager language over it.
 * Evo 1.4 uses names (italian, francais-utf8), Evo 3 uses codes (it, fr).
 */
function gp_load_lang($dir, $language)
{
    $names = array(
        'english' => 'en', 'italian' => 'it', 'german' => 'de', 'spanish' => 'es', 'francais' => 'fr',
        'nederlands' => 'nl', 'russian' => 'ru', 'ukrainian' => 'uk',
    );
    $code = preg_replace('/-utf-?8$/', '', strtolower(trim((string)$language)));
    if (isset($names[$code])) {
        $code = $names[$code];
    }
    $lang = include $dir . 'en.php';
    if ($code !== 'en' && preg_match('/^[a-z]{2}$/', $code) && is_file($dir . $code . '.php')) {
        $lang = array_merge($lang, include $dir . $code . '.php');
    }
    return $lang;
}

/**
 * Replaces {key} placeholders.
 */
function gp_ph($str, array $ph)
{
    foreach ($ph as $k => $v) {
        $str = str_replace('{' . $k . '}', (string)$v, $str);
    }
    return $str;
}

function gp_random($bytes)
{
    return bin2hex(function_exists('random_bytes') ? random_bytes($bytes) : openssl_random_pseudo_bytes($bytes));
}

function gp_end_buffers()
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

function gp_redirect($url)
{
    gp_end_buffers();
    header('Location: ' . $url);
    exit;
}

/**
 * Message box: array(type, html) with type alert|warning|success.
 */
function gp_message(array $m)
{
    return '<div class="gp-msg gp-msg-' . gp_h($m[0]) . '"><button type="button" class="gp-close" onclick="this.parentElement.style.display=\'none\';" aria-label="&times;">&times;</button>' . $m[1] . '</div>';
}

/**
 * Full page of the module.
 */
function gp_page($modx, array $lang, $body, array $messages, $version, $url, $tab)
{
    $theme = preg_replace('/[^A-Za-z0-9_-]/', '', (string)gp_cfg($modx, 'manager_theme', 'default'));
    $assets = (defined('MODX_SITE_URL') ? MODX_SITE_URL : '../') . 'assets/modules/guestpostmanager/';
    $dir = dirname(__DIR__) . '/';
    // the date of the files in the URL: an updated module is never served from the browser cache
    $cssV = $version . '-' . @filemtime($dir . 'css/style.css');
    $jsV = $version . '-' . @filemtime($dir . 'js/guestpostmanager.js');
    // light / dark mode chosen in the manager: EVO_themeMode on Evo 3.x, MODX_themeMode on 1.4
    $modes = array('', 'lightness', 'light', 'dark', 'darkness');
    $mode = 0;
    foreach (array('EVO_themeMode', 'MODX_themeMode') as $cookie) {
        if (isset($_COOKIE[$cookie]) && (int)$_COOKIE[$cookie] > 0 && (int)$_COOKIE[$cookie] < count($modes)) {
            $mode = (int)$_COOKIE[$cookie];
            break;
        }
    }
    if (!$mode) {
        $mode = (int)gp_cfg($modx, 'manager_theme_mode', 3);
    }
    $class = isset($modes[$mode]) ? $modes[$mode] : '';

    $out = '<!DOCTYPE html>
<html class="' . gp_h($class) . '">
<head>
    <meta charset="UTF-8" />
    <title>GuestPostManager</title>
    <link rel="stylesheet" type="text/css" href="media/style/' . gp_h($theme) . '/style.css" />
    <link rel="stylesheet" type="text/css" href="' . gp_h($assets . 'css/style.css?v=' . $cssV) . '" />
    <script src="' . gp_h($assets . 'js/guestpostmanager.js?v=' . $jsV) . '" defer></script>
</head>
<body class="' . gp_h($class) . '">
<h1><i class="fa fa-handshake-o"></i> GuestPostManager <small>' . gp_h($version) . '</small></h1>
<div id="actions"><div class="btn-group">
    <a class="btn btn-secondary" href="index.php?a=106"><i class="fa fa-times-circle"></i><span>' . gp_h($lang['close']) . '</span></a>
</div></div>';
    foreach ($messages as $m) {
        $out .= gp_message($m);
    }
    // not the .tab-pane of the manager: its script would rebuild the tabs
    $out .= '<div class="sectionBody gp"><nav class="gp-tabs">';
    foreach (array('posts' => 'fa-handshake-o', 'links' => 'fa-search', 'sites' => 'fa-globe', 'clients' => 'fa-address-book-o', 'help' => 'fa-question-circle') as $t => $icon) {
        $out .= '<a' . ($t === $tab ? ' class="gp-tab-on" aria-current="page"' : '') . ' href="' . gp_h($url . '&gp_tab=' . $t) . '"><i class="fa ' . $icon . '"></i> ' . gp_h($lang['tab_' . $t]) . '</a>';
    }
    $out .= '</nav>';
    return $out . $body . '</div></body></html>';
}

/** only web addresses go into a link */
function gp_web($url)
{
    return preg_match('~^https?://~i', $url) ? $url : '';
}

/**
 * Address of the article on the site. The text fragment makes the browser scroll
 * to the title of the product; unpublished pages open as a manager preview.
 */
function gp_page_url($docid, $published, $title = '')
{
    $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES, 'UTF-8')));
    return MODX_SITE_URL . 'index.php?id=' . (int)$docid . ($published ? '' : '&z=manprev')
        . ($title !== '' ? '#:~:text=' . str_replace('-', '%2D', rawurlencode($title)) : '');
}

/** heading of a column that can be sorted: first click, the other way, the usual order */
function gp_sort_th($label, $col, $first, array $sort, $url, array $lang, $class = '')
{
    $on = $sort[0] === $col;
    $next = !$on ? $col . '-' . $first : ($sort[1] === $first ? $col . '-' . ($first === 'asc' ? 'desc' : 'asc') : '');
    return '<th' . ($class !== '' ? ' class="' . $class . '"' : '') . ($on ? ' aria-sort="' . ($sort[1] === 'asc' ? 'ascending' : 'descending') . '"' : '') . '><a class="gp-sort" data-sort="' . $col . '" href="' . gp_h($url . '&gp_sort=' . $next)
        . '" title="' . gp_h($lang[$next === '' ? 'sort_off' : 'sort_by']) . '">' . gp_h($label) . ' <i class="fa fa-' . ($on ? 'sort-' . $sort[1] : 'sort') . '" aria-hidden="true"></i></a></th>';
}

/** a text ready to be searched: entities, tags, hard spaces and capitals do not matter */
function gp_plain($text)
{
    $text = html_entity_decode(html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
    $clean = preg_replace(array('/<[^>]*>/u', '/[\x{00AD}\x{200B}-\x{200F}\x{2060}\x{FEFF}]+/u', '/[\s\x{00A0}\x{2000}-\x{200A}\x{202F}\x{3000}]+/u'), array('', '', ' '), $text);
    return trim(mb_strtolower($clean === null ? $text : $clean, 'UTF-8'));
}

/** 2027-03-05 as 05/03/2027 */
function gp_date($day)
{
    return preg_match('/^(\d{4})-(\d\d)-(\d\d)/', (string)$day, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : '';
}

/** 36 months = 3 years */
function gp_months($n, array $lang)
{
    $n = (int)$n;
    if ($n < 0) {
        return $lang['forever'];
    }
    if ($n && $n % 12 === 0) {
        return gp_ph($lang[$n === 12 ? 'one_year' : 'n_years'], array('n' => $n / 12));
    }
    return gp_ph($lang[$n === 1 ? 'one_month' : 'n_months'], array('n' => $n));
}

/** rows of a list in the order chosen by the person; $value gives what to compare */
function gp_sort(array $rows, $way, $value)
{
    $keys = array_map($value, $rows);
    uksort($rows, function ($a, $b) use ($keys, $way) {
        // rows without a value are always last
        if (($keys[$a] === '') !== ($keys[$b] === '')) {
            return $keys[$a] === '' ? 1 : -1;
        }
        $c = is_string($keys[$a]) ? strnatcmp($keys[$a], $keys[$b]) : $keys[$a] <=> $keys[$b];
        return $c ? ($way === 'asc' ? $c : -$c) : $b <=> $a;
    });
    return $rows;
}

/** pages of a list */
function gp_pages($pages, $page, $url)
{
    $out = '';
    for ($i = 1; $i <= $pages && $pages > 1; $i++) {
        if ($i > 2 && $i < $pages - 1 && abs($i - $page) > 3) {
            $out .= substr($out, -3) === '…' ? '' : ' …';
            continue;
        }
        $out .= '<a href="' . gp_h($url . '&gp_page=' . $i) . '"' . ($i === $page ? ' class="gp-page-on" aria-current="page"' : '') . '>' . $i . '</a>';
    }
    return $out === '' ? '' : '<nav class="gp-pages">' . $out . '</nav>';
}

/** configuration of the module; an empty field is a choice, a missing one is the usual value */
function gp_config(array $v)
{
    $text = function ($k, $usual = '') use ($v) {
        return isset($v[$k]) && is_scalar($v[$k]) ? trim((string)$v[$k]) : $usual;
    };
    $number = function ($k, $min, $usual) use ($text) {
        return is_numeric($text($k)) ? max($min, (int)$text($k)) : $usual;
    };
    return array(
        'mark_tv' => $text('guest_tv') !== '' ? $text('guest_tv') : 'GuestTv',
        'mark_value' => $text('mark_value') !== '' ? $text('mark_value') : 'guestpost',
        'list_value' => $text('list_value'),
        'client_tv' => $text('client_tv'),
        // any of them counts as being on the home page
        'home_tvs' => $text('home_tv1') . ',' . $text('home_tv2'),
        'home_value' => $text('home_value'),
        'keep_months' => $number('keep_months', -1, 36),
        'list_months' => $number('list_months', -1, 12),
        'home_days' => $number('home_days', 0, 30),
        'warn_days' => $number('warn_days', 0, 30),
        'mail_to' => $text('mail_to'),
        'dofollow' => in_array(strtolower($text('dofollow')), array('yes', '1'), true),
        'mail_home' => in_array(strtolower($text('mail_home')), array('yes', '1'), true),
    );
}

/** which words describe a flag of a post */
function gp_flag(array $p, $f)
{
    return $f === 'missing' && $p['nolink'] ? 'nolink' : ($f === 'offline' && $p['deleted'] ? 'deleted' : $f);
}

/** address of an article on the site */
function gp_site_url($modx, $id)
{
    $url = (string)$modx->makeUrl((int)$id, '', '', 'full');
    return preg_match('~^https?://~i', $url) ? $url : MODX_SITE_URL . ltrim($url !== '' ? $url : 'index.php?id=' . (int)$id, '/');
}

/** a price typed by a person, as 1234.50; null = empty, false = not a price */
function gp_price($v)
{
    $v = (string)preg_replace('/[€$£\s\x{00A0}\x{202F}\'\x{2019}]+/u', '', (string)$v);
    if ($v === '') {
        return null;
    }
    // the last mark is the decimal one, unless three figures follow it: 1.250 is a thousand and more
    if (preg_match('/^(\d+|\d{1,3}(?:[.,]\d{3})+)(?:[.,](\d{1,2}))?$/D', $v, $p)) {
        $v = str_replace(array('.', ','), '', $p[1]) . '.' . str_pad(isset($p[2]) ? $p[2] : '', 2, '0');
        return (float)$v < 100000000 ? $v : false;
    }
    return false;
}

/** a price to read; $plain: without the mark of the thousands, for the field and the files */
function gp_money($v, array $lang, $plain = false)
{
    return $v === null ? '' : number_format((float)$v, 2, $lang['num_dec'], $plain ? '' : $lang['num_tho']);
}

/** the chosen filter, as a title, and what it means */
function gp_chosen($tab, $state, array $lang)
{
    return '<div class="gp-chosen" id="gpStateText"><h2>' . gp_h($lang['s_' . $tab . '_' . $state]) . '</h2><p>' . gp_h($lang['t_' . $tab . '_' . $state]) . '</p></div>';
}
/** what the site of a client answered, when it is not all right */
function gp_answer(array $l, array $lang)
{
    if ($l['answer'] === 'unsure' && (int)$l['code'] >= 400) {
        // as it was written before 0.5.1
        $l['answer'] = $l['movedto'] !== '' ? 'moved' : 'refused';
    }
    if ($l['present'] && $l['answer'] === 'refused') {
        return '<span class="gp-rel" data-answer="refused" title="' . gp_h($lang['an_refused_t'] . ' (' . (int)$l['code'] . ') ' . gp_ph($lang['checked_on'], array('date' => date('d/m/Y', (int)$l['checkedon'])))) . '">' . gp_h($lang['an_refused']) . '</span>';
    }
    if (!$l['present'] || !in_array($l['answer'], array('gone', 'down', 'moved', 'unsure'), true)) {
        return '';
    }
    $text = gp_ph($lang['an_' . $l['answer']], array('site' => $l['movedto']));
    $class = in_array($l['answer'], array('gone', 'down'), true) ? 'gp-badge gp-flag' : (GuestLinks::toLook($l) ? 'gp-badge' : 'gp-rel');
    return '<span class="' . $class . '" data-answer="' . gp_h($l['answer']) . '" title="' . gp_h($lang['an_' . $l['answer'] . '_t'] . ' ' . gp_ph($lang['checked_on'], array('date' => date('d/m/Y', (int)$l['checkedon'])))) . '">' . gp_h($text . ((int)$l['code'] >= 300 ? ' (' . (int)$l['code'] . ')' : ((int)$l['code'] < 0 ? ' (cURL ' . -(int)$l['code'] . ')' : ''))) . '</span>';
}

/** the links to show for an article: those that need a look must not end under "more" */
function gp_first(array $links)
{
    $first = function ($l) { return $l['present'] && ((int)$l['again'] || in_array($l['answer'], array('gone', 'down'), true) || GuestLinks::toLook($l)) ? 0 : 1; };
    usort($links, function ($a, $b) use ($first) { return array($first($a), (int)$a['id']) <=> array($first($b), (int)$b['id']); });
    return array_slice($links, 0, 5);
}

/** mark "to check again" of a link, with its button */
function gp_again(array $l, $doc, $canEdit, $form, array $lang)
{
    if (!$l['present']) {
        return '';
    }
    $on = (int)$l['again'];
    $says = $on ? '<span class="gp-badge" data-again>' . gp_h(gp_ph($lang['again_on'], array('date' => date('d/m/Y', $on)))) . '</span>' : '';
    if (!$canEdit) {
        return $says;
    }
    if (GuestLinks::toLook($l)) {
        $says .= ' <button class="gp-link" form="' . $form . '" name="gp_do" value="fine:' . (int)$doc . ':' . (int)$l['id'] . '" title="' . gp_h($lang['fine_set_t']) . '">' . gp_h($lang['fine_set']) . '</button>';
    }
    return $says . ' <button class="gp-link" form="' . $form . '" name="gp_do" value="' . ($on ? 'checked' : 'again') . ':' . (int)$doc . ':' . (int)$l['id'] . '" title="' . gp_h($lang[$on ? 'again_off_t' : 'again_set_t']) . '">' . gp_h($lang[$on ? 'again_off' : 'again_set']) . '</button>';
}

/** the name of a site as it is kept: https://www.example.com/ = //example.com = example.com */
function gp_site($text)
{
    return (string)preg_replace(array('~^(https?:)?//~', '~^www\.~', '~/+$~'), '', mb_strtolower(trim($text), 'UTF-8'));
}

/** type of a link, for the search engines */
function gp_rel(array $link, array $lang)
{
    $k = $link['rel'] === '' ? 'normal' : 'marked';
    return '<span class="gp-rel" title="' . gp_h($lang['rel_' . $k . '_t']) . '">' . gp_h($link['rel'] === '' ? $lang['rel_normal'] : $link['rel']) . '</span>';
}
