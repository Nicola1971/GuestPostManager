<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// the sites the articles link to
$gpMarked = $gpPosts->marked();
$gpSites = array();
foreach ($gpStore->rows('SELECT l.host, l.docid, COUNT(*) AS n FROM ' . $gpStore->table('guestposts_links') . ' l INNER JOIN ' . $gpStore->table('site_content') . ' c ON c.id=l.docid AND c.deleted=0' . $gpStore->access() . ' WHERE l.present=1 GROUP BY l.host, l.docid') as $r) {
    $h = $r['host'];
    if (!isset($gpSites[$h])) {
        $gpSites[$h] = array('host' => $h, 'docs' => 0, 'links' => 0, 'marked' => 0, 'ignored' => $gpLinks->isIgnored($h));
    }
    $gpSites[$h]['docs']++;
    $gpSites[$h]['links'] += (int)$r['n'];
    $gpSites[$h]['marked'] += isset($gpMarked[(int)$r['docid']]) ? 1 : 0;
}
$gpSite = gp_site($gpF['q']);
$gpIs = function ($s, $state) { return $state === 'all' || $s['ignored'] === ($state === 'ignored'); };
$gpShown = array_filter($gpSites, function ($s) use ($gpIs, $gpF, $gpSite) { return $gpIs($s, $gpF['state']) && ($gpSite === '' || strpos($s['host'], $gpSite) !== false); });
uasort($gpShown, function ($a, $b) { return array($b['docs'], $a['host']) <=> array($a['docs'], $b['host']); });
if ($gpSort[0] !== '') {
    $gpShown = gp_sort($gpShown, $gpSort[1], function ($s) use ($gpSort) { return $gpSort[0] === 'host' ? $s['host'] : $s['docs']; });
}
$gpTotal = count($gpShown);
$gpCount = max(1, (int)ceil($gpTotal / $gpPer));
$gpPage = min($gpF['page'], $gpCount);
$gpSame = array_filter(array_keys($gpLinks->ignored()), function ($h) use ($gpSites) { return !isset($gpSites[$h]); });
?>
<div class="gp-card">
    <p><?= gp_h($gpLang['sites_intro']) ?></p>
    <form method="get" action="index.php" class="gp-filters">
        <?php $gpHidden(array('gp_tab' => 'sites', 'gp_sort' => $gpF['sort'])); ?>
        <div class="gp-field gp-wide"><label for="gpState"><?= gp_h($gpLang['f_state']) ?></label>
            <select id="gpState" name="gp_state" class="form-control" onchange="this.form.submit()"><?php foreach ($gpStates['sites'] as $s) { ?><option value="<?= $s ?>"<?= $s === $gpF['state'] ? ' selected' : '' ?>><?= gp_h($gpLang['s_sites_' . $s]) ?> (<?= count(array_filter($gpSites, function ($x) use ($gpIs, $s) { return $gpIs($x, $s); })) ?>)</option><?php } ?></select></div>
        <div class="gp-field gp-wide"><label for="gpQ"><?= gp_h($gpLang['f_search']) ?></label><input type="search" id="gpQ" name="gp_q" class="form-control" value="<?= gp_h($gpF['q']) ?>" placeholder="example.com" /></div>
        <div class="gp-field"><span class="gp-label">&nbsp;</span><button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= gp_h($gpLang['search']) ?></button></div>
    </form>
</div>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpForm">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <?php if ($gpCanEdit) { ?>
    <div class="gp-bar gp-bar-top">
        <?php if ($gpTotal) { ?><label><input type="checkbox" id="gpAll" /> <?= gp_h($gpLang['select_page']) ?></label>
        <?php if ($gpF['state'] !== 'ignored') { ?><button class="btn btn-secondary" name="gp_do" value="ignore" data-sel disabled title="<?= gp_h($gpLang['a_ignore_t']) ?>"><i class="fa fa-eye-slash"></i> <?= gp_h($gpLang['a_ignore']) ?></button><?php }
        if ($gpF['state'] !== 'seen') { ?><button class="btn btn-secondary" name="gp_do" value="watch" data-sel disabled><i class="fa fa-eye"></i> <?= gp_h($gpLang['a_watch']) ?></button><?php }} ?>
        <span class="gp-right"><span id="gpShown"><?= gp_h($gpLang['shown_sites']) ?>: <b><?= $gpTotal ?></b> / <?= count($gpSites) ?></span></span>
    </div><?php }
    if (!$gpTotal) { ?><p class="gp-empty-text"><?= gp_h($gpLang['nothing']) ?></p><?php } else { ?>
    <div class="table-responsive"><table class="gp-table" id="gpSites">
    <thead><tr><?php if ($gpCanEdit) { ?><th class="gp-c"></th><?php } ?><?= gp_sort_th($gpLang['h_site'], 'host', 'asc', $gpSort, $gpSortUrl, $gpLang) . gp_sort_th($gpLang['h_articles'], 'articles', 'desc', $gpSort, $gpSortUrl, $gpLang) ?><th><?= gp_h($gpLang['h_marked']) ?></th><th></th></tr></thead>
    <tbody><?php foreach (array_slice($gpShown, ($gpPage - 1) * $gpPer, $gpPer, true) as $s) { ?>
        <tr data-host="<?= gp_h($s['host']) ?>"><?php if ($gpCanEdit) { ?><td class="gp-c"><input type="checkbox" class="gp-check" name="gp_host[]" value="<?= gp_h($s['host']) ?>" aria-label="<?= gp_h($s['host']) ?>" /></td><?php } ?>
            <td><b><?= gp_h($s['host']) ?></b><?php if ($s['ignored']) { ?> <span class="gp-badge"><?= gp_h($gpLang['ignored']) ?></span><?php } ?></td>
            <td><?= $s['docs'] ?></td><td><?= $s['marked'] ?></td>
            <td class="gp-actions"><?php if (!$s['ignored']) { ?><a class="btn btn-sm btn-secondary" href="<?= gp_h($gpPlain . '&gp_tab=links&gp_state=all&gp_q=' . rawurlencode($s['host'])) ?>"><i class="fa fa-files-o"></i> <?= gp_h($gpLang['h_articles']) ?></a> <?php } ?><a class="btn btn-sm btn-secondary" href="<?= gp_h('https://' . $s['host'] . '/') ?>" target="_blank" rel="noopener noreferrer"><i class="fa fa-external-link"></i> <?= gp_h($gpLang['open']) ?></a></td></tr><?php } ?>
    </tbody></table></div>
    <?= gp_pages($gpCount, $gpPage, $gpList) ?>
    <?php } ?>
</form>
<?php if ($gpCanEdit) { ?><form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpAddForm">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <h2><?= gp_h($gpLang['add_title']) ?></h2>
    <div class="gp-bulk"><input type="text" name="gp_add" class="form-control" placeholder="example.com" aria-label="<?= gp_h($gpLang['h_site']) ?>" />
        <button class="btn btn-secondary" name="gp_do" value="ignore"><?= gp_h($gpLang['a_ignore']) ?></button> <button class="btn btn-secondary" name="gp_do" value="watch"><?= gp_h($gpLang['a_watch']) ?></button></div>
    <?php if (count($gpSame)) { ?><p class="gp-info"><?= gp_h(gp_ph($gpLang['ignored_too'], array('list' => implode(', ', $gpSame)))) ?></p><?php } ?>
</form><?php } ?>
