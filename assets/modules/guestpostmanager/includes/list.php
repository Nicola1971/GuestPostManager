<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// the guest posts that the filters show, in their order; also for the export
$gpAll = $gpPosts->all();
$gpSections->load(array_keys($gpAll));
$gpSecItems = array();
foreach ($gpAll as $p) {
    $gpSecItems[$p['id']] = array(1, count($p['flags']) ? 1 : 0);
}
$gpPart = array_filter($gpAll, function ($p) use ($gpSections) { return $gpSections->has($p['id']); });
$gpWords = gp_plain($gpF['q']);
$gpHas = function ($p) use ($gpWords) {
    return $gpWords === '' || $gpWords === (string)$p['id'] || strpos(gp_plain($p['title'] . "\n" . $p['client'] . "\n" . $p['invoice'] . "\n" . $p['note'] . "\n" . implode("\n", array_column($p['links'], 'url')) . "\n" . implode("\n", array_column($p['links'], 'label'))), $gpWords) !== false;
};
$gpFound = array_filter($gpPart, $gpHas);
$gpShown = array_filter($gpFound, function ($p) use ($gpF) { return GuestPosts::is($p, $gpF['state']); });
if ($gpSort[0] !== '') {
    $gpShown = gp_sort($gpShown, $gpSort[1], function ($p) use ($gpSort) {
        switch ($gpSort[0]) {
            case 'id': return $p['id'];
            case 'title': return gp_plain($p['title']);
            case 'client': return gp_plain($p['client']);
            case 'online': return $p['start'];
            case 'home': return count($p['home']) ? $p['homeuntil'] : '';
        }
        return $p['until'];
    });
} elseif ($gpF['state'] !== 'all') {
    // the most urgent first, then the nearest deadline
    uasort($gpShown, function ($a, $b) {
        $k = function ($p) {
            return array(count($p['flags']) ? array_search($p['flags'][0], GuestPosts::$todo, true) : 99, $p['until'] === '' ? '9999' : $p['until'], $p['id']);
        };
        return $k($a) <=> $k($b);
    });
}
