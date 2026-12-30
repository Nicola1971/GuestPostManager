<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// articles with links to other sites that the filters show, in their order; also for the check of the links
$gpMarked = $gpPosts->marked();
$gpAgreed = $gpPosts->agreements();
$gpByDoc = array_filter(array_map(function ($list) {
    return array_values(array_filter($list, function ($l) { return $l['present'] && !$l['ignored']; }));
}, $gpLinks->byArticle()));
$gpUsed = array();
foreach ($gpByDoc as $list) {
    foreach (array_unique(array_column($list, 'host')) as $h) {
        $gpUsed[$h] = (isset($gpUsed[$h]) ? $gpUsed[$h] : 0) + 1;
    }
}
$gpArts = array();
foreach (array_chunk(array_keys($gpByDoc), 500) as $some) {
    foreach ($gpStore->rows('SELECT c.id, c.pagetitle, c.published, c.publishedon, c.createdon FROM ' . $gpStore->table('site_content') . ' c WHERE c.deleted=0 AND c.id IN (' . implode(',', $some) . ')' . $gpStore->access()) as $r) {
        $id = (int)$r['id'];
        $on = (int)$r['publishedon'] ?: (int)$r['createdon'];
        $gpArts[$id] = array('id' => $id, 'title' => trim((string)$r['pagetitle']), 'published' => (bool)(int)$r['published'], 'online' => $on > 86400 ? date('Y-m-d', $on) : '', 'links' => $gpByDoc[$id],
            'state' => isset($gpMarked[$id]) ? 'marked' : (isset($gpAgreed[$id]) && $gpAgreed[$id]['state'] === 'no' ? 'no' : 'new'));
    }
}
$gpSections->load(array_keys($gpArts));
$gpSecItems = array_map(function ($a) { return array(1, $a['state'] === 'new' ? 1 : 0); }, $gpArts);
$gpPart = array_filter($gpArts, function ($a) use ($gpSections) { return $gpSections->has($a['id']); });
$gpWords = gp_plain($gpF['q']);
// the name of a site finds its links, also with www, http or in a subdomain, but not other names that contain it
$gpSite = gp_site($gpF['q']);
$gpSite = isset($gpUsed[$gpSite]) ? $gpSite : '';
$gpHas = function ($a) use ($gpWords, $gpSite) {
    if ($gpSite !== '') {
        foreach ($a['links'] as $l) {
            if (GuestLinks::inList($l['host'], array($gpSite => true))) {
                return true;
            }
        }
        return strpos(gp_plain($a['title'] . "\n" . implode("\n", array_column($a['links'], 'label'))), $gpWords) !== false;
    }
    return $gpWords === '' || $gpWords === (string)$a['id'] || strpos(gp_plain($a['title'] . "\n" . implode("\n", array_column($a['links'], 'url')) . "\n" . implode("\n", array_column($a['links'], 'label'))), $gpWords) !== false;
};
$gpIs = function ($a, $s) {
    return $s === 'all' || ($s === 'again' ? count(array_filter(array_column($a['links'], 'again'))) > 0 : $a['state'] === $s);
};
$gpFound = array_filter($gpPart, $gpHas);
$gpShown = gp_sort(array_filter($gpFound, function ($a) use ($gpIs, $gpF) { return $gpIs($a, $gpF['state']); }), $gpSort[1] ?: 'desc', function ($a) use ($gpSort) {
    switch ($gpSort[0]) {
        case 'title': return gp_plain($a['title']);
        case 'online': return $a['online'];
        case 'links': return count($a['links']);
    }
    return $a['id'];
});
