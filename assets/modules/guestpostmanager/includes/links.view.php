<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// articles with links to other sites, to find the guest posts that are not marked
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
$gpIs = function ($a, $s) { return $s === 'all' || $a['state'] === $s; };
$gpFound = array_filter($gpPart, $gpHas);
$gpShown = gp_sort(array_filter($gpFound, function ($a) use ($gpIs, $gpF) { return $gpIs($a, $gpF['state']); }), $gpSort[1] ?: 'desc', function ($a) use ($gpSort) {
    switch ($gpSort[0]) {
        case 'title': return gp_plain($a['title']);
        case 'online': return $a['online'];
        case 'links': return count($a['links']);
    }
    return $a['id'];
});
$gpTotal = count($gpShown);
$gpCount = max(1, (int)ceil($gpTotal / $gpPer));
$gpPage = min($gpF['page'], $gpCount);
$gpKinds = $gpPosts->kinds();
?>
<div class="gp-card">
    <p><?= gp_h($gpLang['links_intro']) ?></p>
    <?php if ($gpCanEdit) { ?><form method="post" action="<?= gp_h($gpHere) ?>" class="gp-buttons">
        <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
        <button class="btn btn-primary" name="gp_do" value="scan"><i class="fa fa-refresh"></i> <?= gp_h($gpLang['scan']) ?></button>
        <span class="gp-info"><?= gp_h(gp_ph($gpLang['scan_last'], array('date' => date('d/m/Y H:i', $gpScan)))) ?></span>
    </form><?php } ?>
</div>
<div class="gp-card">
    <form method="get" action="index.php" class="gp-filters gp-filters-6">
        <?php $gpHidden(array('gp_tab' => 'links', 'gp_sort' => $gpF['sort'])); ?>
        <div class="gp-field gp-wide"><label for="gpState"><?= gp_h($gpLang['f_state']) ?></label>
            <select id="gpState" name="gp_state" class="form-control" onchange="this.form.submit()"><?php foreach ($gpStates['links'] as $s) { ?><option value="<?= $s ?>"<?= $s === $gpF['state'] ? ' selected' : '' ?>><?= gp_h($gpLang['s_links_' . $s]) ?> (<?= count(array_filter($gpPart, function ($a) use ($gpIs, $s) { return $gpIs($a, $s); })) ?>)</option><?php } ?></select></div>
        <div class="gp-field gp-wide"><label for="gpQ"><?= gp_h($gpLang['f_search']) ?></label>
            <input type="search" id="gpQ" name="gp_q" class="form-control" value="<?= gp_h($gpF['q']) ?>" placeholder="<?= gp_h($gpLang['ph_links']) ?>" /></div>
        <div class="gp-field"><span class="gp-label">&nbsp;</span><button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= gp_h($gpLang['search']) ?></button></div>
<?php include $gpPath . 'includes/section.php'; ?>
    </form>
    <div class="gp-resetline"><?= $gpOnLine() ?></div>
</div>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpForm">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <?php $gpElse = $gpF['q'] !== '' ? count(array_filter($gpArts, $gpHas)) - $gpTotal : 0;
    if ($gpElse > 0) { ?><p class="gp-warnbox" id="gpElse"><?= gp_h(gp_ph($gpLang['else_found'], array('n' => $gpElse))) ?> <a href="<?= gp_h($gpPlain . '&gp_tab=links&gp_state=all&gp_q=' . rawurlencode($gpF['q'])) ?>"><?= gp_h($gpLang['else_show']) ?></a></p><?php }
    if (!$gpTotal) { ?><p class="gp-empty-text"><?= gp_h($gpLang['nothing']) ?></p><?php } else {
    if ($gpCanEdit) { ?>
    <div class="gp-bar gp-bar-top">
        <label><input type="checkbox" id="gpAll" /> <?= gp_h($gpLang['select_page']) ?></label>
        <button class="btn btn-secondary" name="gp_do" value="mark_post" data-sel disabled title="<?= gp_h(gp_ph($gpLang['a_mark_t'], array('tv' => $gpCfg['mark_tv'], 'value' => $gpKinds['post']))) ?>"><i class="fa fa-tag"></i> <?= gp_h($gpLang['a_mark_post']) ?></button>
        <?php if (isset($gpKinds['list'])) { ?><button class="btn btn-secondary" name="gp_do" value="mark_list" data-sel disabled title="<?= gp_h(gp_ph($gpLang['a_mark_t'], array('tv' => $gpCfg['mark_tv'], 'value' => $gpKinds['list']))) ?>"><i class="fa fa-tags"></i> <?= gp_h($gpLang['a_mark_list']) ?></button><?php } ?>
        <?php if ($gpF['state'] !== 'no') { ?><button class="btn btn-secondary" name="gp_do" value="no" data-sel disabled title="<?= gp_h($gpLang['a_no_t']) ?>"><i class="fa fa-ban"></i> <?= gp_h($gpLang['a_no']) ?></button><?php }
        if ($gpF['state'] === 'no' || $gpF['state'] === 'all') { ?><button class="btn btn-secondary" name="gp_do" value="maybe" data-sel disabled><i class="fa fa-undo"></i> <?= gp_h($gpLang['a_maybe']) ?></button><?php } ?>
        <span class="gp-right"><span id="gpShown"><?= gp_h($gpLang['shown']) ?>: <b><?= $gpTotal ?></b> / <?= count($gpPart) ?></span></span>
    </div><?php } ?>
    <div class="table-responsive"><table class="gp-table" id="gpArticles">
    <thead><tr><?php if ($gpCanEdit) { ?><th class="gp-c"></th><?php }
        echo gp_sort_th('ID', 'id', 'desc', $gpSort, $gpSortUrl, $gpLang, 'gp-id') . gp_sort_th($gpLang['h_article'], 'title', 'asc', $gpSort, $gpSortUrl, $gpLang)
            . gp_sort_th($gpLang['h_online'], 'online', 'desc', $gpSort, $gpSortUrl, $gpLang) . gp_sort_th($gpLang['h_links'], 'links', 'asc', $gpSort, $gpSortUrl, $gpLang) ?><th></th></tr></thead>
    <tbody><?php foreach (array_slice($gpShown, ($gpPage - 1) * $gpPer, $gpPer, true) as $a) { ?>
        <tr data-doc="<?= $a['id'] ?>">
            <?php if ($gpCanEdit) { ?><td class="gp-c"><input type="checkbox" class="gp-check" name="gp_sel[]" value="<?= $a['id'] ?>" aria-label="<?= gp_h($a['title']) ?>" /></td><?php } ?>
            <td class="gp-id"><?= $a['id'] ?></td>
            <td><a href="index.php?a=27&amp;id=<?= $a['id'] ?>" target="main"><b><?= gp_h($a['title']) ?></b></a><small><?= $a['published'] ? '' : gp_h($gpLang['unpublished']) ?></small>
                <?php if ($a['state'] !== 'new') { ?><span class="gp-badge gp-ok"><?= gp_h($a['state'] === 'no' ? $gpLang['s_links_no'] : implode(', ', array_map(function ($k) use ($gpLang) { return $gpLang['kind_' . $k]; }, $gpMarked[$a['id']]))) ?></span><?php } ?></td>
            <td class="gp-date"><?= gp_date($a['online']) ?></td>
            <td><ul class="gp-hosts"><?php foreach ($a['links'] as $i => $l) { if ($i === 6) { ?></ul><details><summary><?= gp_h(gp_ph($gpLang['more'], array('n' => count($a['links']) - 6))) ?></summary><ul class="gp-hosts"><?php } ?>
                <li><a href="<?= gp_h(preg_replace('~^//~', 'https://', $l['url'])) ?>" target="_blank" rel="noopener noreferrer" title="<?= gp_h($l['url']) ?>"><?= gp_h($l['host']) ?></a> <?= gp_rel($l, $gpLang) ?> <span class="gp-info" title="<?= gp_h($gpLang['used_t']) ?>"><?= gp_h(gp_ph($gpLang[$gpUsed[$l['host']] === 1 ? 'used_one' : 'used'], array('n' => $gpUsed[$l['host']]))) ?></span>
                    <?php if ($gpCanEdit) { ?><button type="button" class="gp-link" data-ignore="<?= gp_h($l['host']) ?>" title="<?= gp_h($gpLang['a_ignore_t']) ?>"><?= gp_h($gpLang['a_ignore']) ?></button><?php } ?>
                    <small><?= gp_h($l['label'] !== '' ? $l['label'] : $gpLang['nolabel']) ?></small></li><?php } ?></ul><?= count($a['links']) > 6 ? '</details>' : '' ?></td>
            <td class="gp-actions">
                <a class="btn btn-sm btn-secondary" href="<?= gp_h(gp_page_url($a['id'], $a['published'], $a['links'][0]['label'])) ?>" target="_blank" rel="noopener"><i class="fa fa-eye"></i> <?= gp_h($gpLang['page']) ?></a>
                <?php if ($gpCanEdit && $a['state'] === 'marked') { ?><a class="btn btn-sm btn-primary" href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=all&gp_edit=' . $a['id']) ?>"><i class="fa fa-pencil"></i> <?= gp_h($gpLang['agreement']) ?></a><?php }
                elseif ($gpCanEdit) { ?><button type="button" class="btn btn-sm btn-secondary" data-one="mark_post" title="<?= gp_h($gpLang['a_mark_post']) ?>" aria-label="<?= gp_h($gpLang['a_mark_post'] . ': ' . $a['title']) ?>"><i class="fa fa-tag"></i></button>
                <button type="button" class="btn btn-sm btn-secondary" data-one="<?= $a['state'] === 'no' ? 'maybe' : 'no' ?>" title="<?= gp_h($gpLang[$a['state'] === 'no' ? 'a_maybe' : 'a_no']) ?>" aria-label="<?= gp_h($gpLang[$a['state'] === 'no' ? 'a_maybe' : 'a_no'] . ': ' . $a['title']) ?>"><i class="fa fa-<?= $a['state'] === 'no' ? 'undo' : 'ban' ?>"></i></button><?php } ?>
            </td>
        </tr><?php } ?>
    </tbody></table></div>
    <?= gp_pages($gpCount, $gpPage, $gpList) ?>
    <?php } ?>
</form>
