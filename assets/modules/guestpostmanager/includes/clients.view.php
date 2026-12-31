<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// what each client has on the site
$gpAll = $gpPosts->all();
$gpToday = date('Y-m-d');
$gpHomeOn = count(GuestPosts::positions($gpCfg['home_tvs'])) > 0;
$gpWords = gp_plain($gpF['q']);
$gpRows = array();
$gpLoose = 0; // found, but without a client
foreach ($gpAll as $p) {
    if (!$gpSections->has($p['id']) || !$gpPeriod->has($p['start'])) {
        continue;
    }
    $k = gp_plain($p['client']);
    // the words are in the post, not in the name of the client: that post is shown first
    $p['hit'] = $gpWords !== '' && strpos($k, $gpWords) === false && strpos(gp_plain($p['invoice'] . "\n" . $p['title'] . "\n" . implode("\n", array_column($p['paid'], 'host'))), $gpWords) !== false;
    $gpLoose += $k === '' && $p['hit'] ? 1 : 0;
    if (!isset($gpRows[$k])) {
        $gpRows[$k] = array('name' => $p['client'], 'posts' => 0, 'running' => 0, 'todo' => 0, 'home' => 0, 'next' => '', 'hosts' => array(), 'items' => array(), 'hits' => 0);
    }
    $c = &$gpRows[$k];
    $c['posts']++;
    $c['items'][] = $p;
    $c['hits'] += $p['hit'] ? 1 : 0;
    $c['running'] += $p['running'] ? 1 : 0;
    $c['todo'] += count($p['flags']) ? 1 : 0;
    $c['home'] += count($p['home']) ? 1 : 0;
    if ($p['running'] && $p['until'] !== '' && ($c['next'] === '' || $p['until'] < $c['next'])) {
        $c['next'] = $p['until'];
    }
    foreach ($p['paid'] as $l) {
        $c['hosts'][$l['host']] = $l['host'];
    }
    unset($c);
}
$gpNobody = isset($gpRows['']) ? $gpRows['']['posts'] : 0;
unset($gpRows['']);
$gpAny = count($gpRows) > 0;
if ($gpWords !== '') {
    $gpRows = array_filter($gpRows, function ($c) use ($gpWords) { return $c['hits'] || strpos(gp_plain($c['name']), $gpWords) !== false; });
}
$gpRows = gp_sort($gpRows, $gpSort[1] ?: 'asc', function ($c) use ($gpSort) {
    return $gpSort[0] === 'posts' ? $c['posts'] : ($gpSort[0] === 'next' ? $c['next'] : gp_plain($c['name']));
});
?>
<div class="gp-card">
<?php if (!$gpClientTv) { ?><p class="gp-empty-text"><?= gp_h($gpLang['clients_unset']) ?></p><?php } else { ?>
    <?php if ($gpAny || $gpWords !== '' || $gpPeriod->on()) { ?><form method="get" action="index.php" class="gp-filters gp-filters-1 gp-filters-p">
        <?php $gpHidden(array('gp_tab' => 'clients', 'gp_sort' => $gpF['sort'])); ?>
        <div class="gp-field gp-wide"><label for="gpQ"><?= gp_h($gpLang['f_search']) ?></label>
            <input type="search" id="gpQ" name="gp_q" class="form-control" value="<?= gp_h($gpF['q']) ?>" placeholder="<?= gp_h($gpLang['ph_clients']) ?>" /></div>
        <?php // the year writes the two dates
        $gpYear = $gpPeriod->year(); ?><div class="gp-field"><label for="gpYear"><?= gp_h($gpLang['p_year']) ?></label>
            <select id="gpYear" class="form-control" title="<?= gp_h($gpLang['p_t']) ?>"><option value=""><?= gp_h($gpLang['y_any']) ?></option><?php if ($gpPeriod->on() && !$gpYear) { ?><option value="-" selected><?= gp_h($gpLang['p_other']) ?></option><?php }
            foreach ($gpPeriod->years(array_column($gpAll, 'start')) as $y) { ?><option value="<?= $y ?>"<?= $y === $gpYear ? ' selected' : '' ?>><?= $y ?></option><?php } ?></select></div>
        <div class="gp-field"><label for="gpFrom"><?= gp_h($gpLang['p_from']) ?></label><input type="date" id="gpFrom" name="gp_from" class="form-control" title="<?= gp_h($gpLang['p_t']) ?>" value="<?= gp_h($gpPeriod->from) ?>" /></div>
        <div class="gp-field"><label for="gpTo"><?= gp_h($gpLang['p_to']) ?></label><input type="date" id="gpTo" name="gp_to" class="form-control" title="<?= gp_h($gpLang['p_t']) ?>" value="<?= gp_h($gpPeriod->to) ?>" /></div>
        <div class="gp-field"><span class="gp-label">&nbsp;</span><button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= gp_h($gpLang['search']) ?></button></div>
    </form><?php }
    if ($gpSections->on() || $gpPeriod->on() || $gpF['q'] !== '') { ?><div class="gp-resetline"><?= $gpOnLine() ?></div><?php }
    if ($gpPeriod->on()) { ?><p class="gp-info" id="gpPeriodNote"><?= gp_h($gpLang['p_note']) ?></p><?php }
    if ($gpLoose) { ?><p class="gp-warnbox" id="gpLoose"><?= gp_h(gp_ph($gpLang['clients_loose'], array('n' => $gpLoose))) ?> <a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=all&gp_q=' . rawurlencode($gpF['q'])) ?>"><?= gp_h($gpLang['else_show']) ?></a></p><?php }
    if ($gpNobody && $gpWords === '') { ?><p class="gp-warnbox"><?= gp_h(gp_ph($gpLang['clients_nobody'], array('n' => $gpNobody))) ?> <a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=noclient') ?>"><?= gp_h($gpLang['else_show']) ?></a></p><?php }
    if (!count($gpRows)) { ?><p class="gp-empty-text"><?= gp_h($gpLang['nothing']) ?></p><?php } else { ?>
    <div class="table-responsive"><table class="gp-table" id="gpClientsTable">
    <thead><tr><?= gp_sort_th($gpLang['h_client'], 'client', 'asc', $gpSort, $gpSortUrl, $gpLang) . gp_sort_th($gpLang['shown'], 'posts', 'desc', $gpSort, $gpSortUrl, $gpLang) ?><th><?= gp_h($gpLang['s_posts_running']) ?></th><th><?= gp_h($gpLang['s_posts_todo']) ?></th><?= gp_sort_th($gpLang['h_next'], 'next', 'asc', $gpSort, $gpSortUrl, $gpLang) ?><th><?= gp_h($gpLang['h_paid']) ?></th><th></th></tr></thead>
    <tbody><?php $gpNr = 0; foreach ($gpRows as $c) { $gpNr++;
        // what is to do first, then the nearest deadline
        usort($c['items'], function ($a, $b) { return array($a['hit'] ? 0 : 1, count($a['flags']) ? 0 : 1, $a['until'] === '' ? '9999' : $a['until'], $a['id']) <=> array($b['hit'] ? 0 : 1, count($b['flags']) ? 0 : 1, $b['until'] === '' ? '9999' : $b['until'], $b['id']); }); ?><tr class="gp-client">
        <td><button type="button" class="gp-acc" aria-expanded="<?= $c['hits'] ? 'true' : 'false' ?>" aria-controls="gpClient<?= $gpNr ?>" data-client="<?= gp_h($c['name']) ?>"><b><?= gp_h($c['name']) ?></b></button></td><td><?= $c['posts'] ?></td><td><?= $c['running'] ?></td>
        <td><?= $c['todo'] ? '<span class="gp-badge">' . $c['todo'] . '</span>' : '0' ?></td><td class="gp-date"><?= gp_date($c['next']) ?></td><td><?= gp_h(implode(', ', array_slice($c['hosts'], 0, 8)) . (count($c['hosts']) > 8 ? '…' : '')) ?></td>
        <td class="gp-actions"><?php if ($gpCanEdit) { ?><form method="post" action="<?= gp_h($gpHere) ?>"><input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" /><input type="hidden" name="gp_client" value="<?= gp_h($c['name']) ?>" /><?php foreach (GuestExport::formats() as $f) { ?><button class="btn btn-sm btn-secondary" name="gp_do" value="client_<?= $f ?>" title="<?= gp_h($gpLang['client_file_t']) ?>"><?= strtoupper($f === 'xlsx' ? 'Excel' : $f) ?></button> <?php } ?></form><?php } ?></td></tr>
        <tr class="gp-sub" id="gpClient<?= $gpNr ?>"<?= $c['hits'] ? '' : ' hidden' ?>><td colspan="7"><div class="table-responsive"><table class="gp-table">
            <thead><tr><th class="gp-id">ID</th><th><?= gp_h($gpLang['h_article']) ?></th><th><?= gp_h($gpLang['invoice']) ?></th><th><?= gp_h($gpLang['x_price']) ?></th><th><?= gp_h($gpLang['h_paid']) ?></th><th><?= gp_h($gpLang['h_online']) ?></th><th><?= gp_h($gpLang['h_until']) ?></th><?php if ($gpHomeOn) { ?><th><?= gp_h($gpLang['h_home']) ?></th><?php } ?><th></th></tr></thead>
            <tbody><?php foreach ($c['items'] as $p) { ?><tr data-doc="<?= $p['id'] ?>"<?= $p['hit'] ? ' class="gp-hit"' : '' ?>><?php include $gpPath . 'includes/cells.php'; ?></tr><?php } ?></tbody></table></div></td></tr><?php } ?>
    </tbody></table></div><?php }} ?>
</div>
