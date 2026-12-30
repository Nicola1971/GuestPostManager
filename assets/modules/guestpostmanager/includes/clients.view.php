<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// what each client has on the site
$gpAll = $gpPosts->all();
$gpToday = date('Y-m-d');
$gpRows = array();
foreach ($gpAll as $p) {
    if (!$gpSections->has($p['id'])) {
        continue;
    }
    $k = gp_plain($p['client']);
    if (!isset($gpRows[$k])) {
        $gpRows[$k] = array('name' => $p['client'], 'posts' => 0, 'running' => 0, 'todo' => 0, 'home' => 0, 'next' => '', 'hosts' => array());
    }
    $c = &$gpRows[$k];
    $c['posts']++;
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
$gpRows = gp_sort($gpRows, $gpSort[1] ?: 'asc', function ($c) use ($gpSort) {
    return $gpSort[0] === 'posts' ? $c['posts'] : ($gpSort[0] === 'next' ? $c['next'] : gp_plain($c['name']));
});
?>
<div class="gp-card">
<?php if (!$gpClientTv) { ?><p class="gp-empty-text"><?= gp_h($gpLang['clients_unset']) ?></p><?php } else { ?>
    <?php if ($gpSections->on()) { ?><div class="gp-resetline"><?= $gpOnLine() ?></div><?php }
    if ($gpNobody) { ?><p class="gp-warnbox"><?= gp_h(gp_ph($gpLang['clients_nobody'], array('n' => $gpNobody))) ?> <a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=noclient') ?>"><?= gp_h($gpLang['else_show']) ?></a></p><?php }
    if (!count($gpRows)) { ?><p class="gp-empty-text"><?= gp_h($gpLang['nothing']) ?></p><?php } else { ?>
    <div class="table-responsive"><table class="gp-table" id="gpClientsTable">
    <thead><tr><?= gp_sort_th($gpLang['h_client'], 'client', 'asc', $gpSort, $gpSortUrl, $gpLang) . gp_sort_th($gpLang['shown'], 'posts', 'desc', $gpSort, $gpSortUrl, $gpLang) ?><th><?= gp_h($gpLang['s_posts_running']) ?></th><th><?= gp_h($gpLang['s_posts_todo']) ?></th><?= gp_sort_th($gpLang['h_next'], 'next', 'asc', $gpSort, $gpSortUrl, $gpLang) ?><th><?= gp_h($gpLang['h_paid']) ?></th><th></th></tr></thead>
    <tbody><?php foreach ($gpRows as $c) { ?><tr>
        <td><a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=all&gp_q=' . rawurlencode($c['name'])) ?>"><b><?= gp_h($c['name']) ?></b></a></td><td><?= $c['posts'] ?></td><td><?= $c['running'] ?></td>
        <td><?= $c['todo'] ? '<span class="gp-badge">' . $c['todo'] . '</span>' : '0' ?></td><td class="gp-date"><?= gp_date($c['next']) ?></td><td><?= gp_h(implode(', ', array_slice($c['hosts'], 0, 8)) . (count($c['hosts']) > 8 ? '…' : '')) ?></td>
        <td class="gp-actions"><?php if ($gpCanEdit) { ?><form method="post" action="<?= gp_h($gpHere) ?>"><input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" /><input type="hidden" name="gp_client" value="<?= gp_h($c['name']) ?>" /><?php foreach (GuestExport::formats() as $f) { ?><button class="btn btn-sm btn-secondary" name="gp_do" value="client_<?= $f ?>" title="<?= gp_h($gpLang['client_file_t']) ?>"><?= strtoupper($f === 'xlsx' ? 'Excel' : $f) ?></button> <?php } ?></form><?php } ?></td></tr><?php } ?>
    </tbody></table></div><?php }} ?>
</div>
