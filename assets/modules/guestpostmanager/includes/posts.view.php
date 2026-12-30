<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
include $gpPath . 'includes/list.php';
$gpTotal = count($gpShown);
$gpCount = max(1, (int)ceil($gpTotal / $gpPer));
$gpPage = min($gpF['page'], $gpCount);
$gpHomeOn = count(GuestPosts::positions($gpCfg['home_tvs'])) > 0;
$gpToday = date('Y-m-d');
$gpNumbers = array();
foreach ($gpStates['posts'] as $s) {
    $gpNumbers[$s] = count(array_filter($gpPart, function ($p) use ($s) { return GuestPosts::is($p, $s); }));
}
if (!$gpHomeOn) {
    unset($gpNumbers['homedo'], $gpNumbers['home']);
}
if (!$gpClientTv) {
    unset($gpNumbers['noclient']);
}
$gpNames = $gpClientTv ? array_unique($gpPosts->clients()) : array();
sort($gpNames);
?>
<?php if (!count($gpAll)) { ?><div class="gp-card" id="gpNone"><h2><?= gp_h($gpLang['none_title']) ?></h2>
    <p><?= gp_h(gp_ph($gpLang['none_text'], array('tv' => $gpCfg['mark_tv'], 'value' => implode(', ', $gpPosts->kinds())))) ?></p>
    <div class="gp-buttons"><a class="btn btn-primary" href="<?= gp_h($gpUrl . '&gp_tab=links') ?>"><i class="fa fa-search"></i> <?= gp_h($gpLang['none_go']) ?></a></div></div>
<?php } else { ?>
<div class="gp-card">
    <nav class="gp-sum" aria-label="<?= gp_h($gpLang['f_state']) ?>"><?php foreach ($gpNumbers as $s => $n) { ?><a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=' . $s) ?>" data-state="<?= $s ?>" title="<?= gp_h($gpLang['t_posts_' . $s]) ?>"<?= $s === $gpF['state'] ? ' class="gp-sum-on" aria-current="true"' : '' ?>><?= gp_h($gpLang['s_posts_' . $s]) ?> <b><?= $n ?></b><?php if ($n > 0 && in_array($s, array('gone', 'dead', 'expired', 'homedo'), true)) { ?><i class="gp-alert" aria-hidden="true"></i><?php } ?></a><?php } ?></nav>
    <form method="get" action="index.php" class="gp-filters gp-filters-7">
        <?php $gpHidden(array('gp_tab' => 'posts', 'gp_state' => $gpF['state'], 'gp_sort' => $gpF['sort'])); ?>
        <div class="gp-field gp-wide"><label for="gpQ"><?= gp_h($gpLang['f_search']) ?></label>
            <input type="search" id="gpQ" name="gp_q" class="form-control" value="<?= gp_h($gpF['q']) ?>" placeholder="<?= gp_h($gpLang['ph_posts']) ?>" /></div>
        <div class="gp-field"><span class="gp-label">&nbsp;</span><button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= gp_h($gpLang['search']) ?></button></div>
<?php include $gpPath . 'includes/section.php'; ?>
    </form>
    <div class="gp-resetline"><?= $gpOnLine() ?>
        <?php if ($gpCanEdit && GuestCheck::ready()) { $gpLast = 0; foreach ($gpAll as $p) { foreach ($p['paid'] as $l) { $gpLast = max($gpLast, (int)$l['checkedon']); } } ?>
        <span class="gp-info gp-checkline" id="gpCheckText" data-run="<?= gp_h($gpLang['check_run']) ?>" data-end="<?= gp_h($gpLang['check_end']) ?>" data-net="<?= gp_h($gpLang['check_net']) ?>" aria-live="polite"><?= gp_h($gpLast ? gp_ph($gpLang['check_last'], array('date' => date('d/m/Y H:i', $gpLast))) : $gpLang['check_never']) ?></span>
        <button type="button" class="btn btn-sm btn-secondary" id="gpCheck" data-url="<?= gp_h($gpHere) ?>" data-token="<?= gp_h($gpToken) ?>" data-now="<?= time() ?>" title="<?= gp_h($gpLang['check_t']) ?>"><i class="fa fa-heartbeat"></i> <?= gp_h($gpLang['check']) ?></button><?php } ?></div>
    <?php if (!$gpHomeOn) { ?><p class="gp-info" id="gpNoHome"><?= gp_h($gpLang['home_unset']) ?></p><?php } ?>
</div>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpForm">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <?php $gpElse = $gpF['q'] !== '' ? count(array_filter($gpAll, $gpHas)) - $gpTotal : 0;
    if ($gpElse > 0) { ?><p class="gp-warnbox" id="gpElse"><?= gp_h(gp_ph($gpLang['else_found'], array('n' => $gpElse))) ?> <a href="<?= gp_h($gpPlain . '&gp_tab=posts&gp_state=all&gp_q=' . rawurlencode($gpF['q'])) ?>"><?= gp_h($gpLang['else_show']) ?></a></p><?php }
    if (!$gpTotal) { ?><p class="gp-empty-text"><?= gp_h($gpLang[$gpF['state'] === 'todo' && $gpF['q'] === '' ? 'todo_none' : 'nothing']) ?></p><?php } else {
    if ($gpCanEdit) { ?>
    <div class="gp-bar gp-bar-top">
        <label><input type="checkbox" id="gpAll" /> <?= gp_h($gpLang['select_page']) ?></label>
        <button class="btn btn-secondary" name="gp_do" value="close" data-sel disabled title="<?= gp_h($gpLang['a_close_t']) ?>"><i class="fa fa-check"></i> <?= gp_h($gpLang['a_close']) ?></button>
        <button class="btn btn-secondary" name="gp_do" value="reopen" data-sel disabled title="<?= gp_h($gpLang['a_reopen_t']) ?>"><i class="fa fa-undo"></i> <?= gp_h($gpLang['a_reopen']) ?></button>
        <button class="btn btn-secondary" name="gp_do" value="unmark" data-sel disabled title="<?= gp_h(gp_ph($gpLang['a_unmark_t'], array('tv' => $gpCfg['mark_tv']))) ?>"><i class="fa fa-times"></i> <?= gp_h($gpLang['a_unmark']) ?></button>
        <button class="btn btn-secondary" name="gp_do" value="remove" data-sel disabled title="<?= gp_h($gpLang['a_remove_t']) ?>"><i class="fa fa-chain-broken"></i> <?= gp_h($gpLang['a_remove']) ?></button>
        <button type="button" class="btn btn-secondary" id="gpExportOpen" aria-expanded="false" aria-controls="gpExport"><i class="fa fa-download"></i> <?= gp_h($gpLang['export']) ?></button>
        <span class="gp-right"><span id="gpShown"><?= gp_h($gpLang['shown']) ?>: <b><?= $gpTotal ?></b> / <?= count($gpPart) ?></span></span>
    </div>
    <div class="gp-bulk">
        <label for="gpWhat"><?= gp_h($gpLang['bulk']) ?></label>
        <select id="gpWhat" class="form-control"><?php foreach ($gpClientTv ? array('set_client', 'set_months', 'extend') : array('set_months', 'extend') as $k) { ?><option value="<?= $k ?>"><?= gp_h($gpLang['b_' . $k]) ?></option><?php } ?></select>
        <input type="text" name="gp_value" id="gpValue" class="form-control" list="gpClients" aria-label="<?= gp_h($gpLang['bulk_value']) ?>" data-months="<?= gp_h($gpLang['ph_months']) ?>" data-client="<?= gp_h($gpLang['ph_client']) ?>" />
        <button class="btn btn-secondary" name="gp_do" id="gpBulkGo" value="set_client" data-sel disabled><?= gp_h($gpLang['apply']) ?></button>
    </div>
    <div class="gp-export" id="gpExport" hidden>
        <p class="gp-info"><?= gp_h($gpLang['export_t']) ?></p>
        <?php $gpChosen = isset($gpOpt['export_' . $gpUser]) ? explode(' ', $gpOpt['export_' . $gpUser]) : GuestExport::defaults(); ?>
        <div class="gp-cols"><?php foreach (GuestExport::columns($gpLang) as $k => $n) { ?><label><input type="checkbox" name="gp_cols[]" value="<?= $k ?>"<?= in_array($k, $gpChosen, true) ? ' checked' : '' ?> /> <?= gp_h($n) ?></label><?php } ?></div>
        <div class="gp-buttons"><?php foreach (GuestExport::formats() as $k) { ?><button class="btn btn-secondary" name="gp_do" value="export_<?= $k ?>"><i class="fa fa-file-<?= $k === 'pdf' ? 'pdf' : ($k === 'xlsx' ? 'excel' : 'text') ?>-o"></i> <?= gp_h($gpLang['as_' . $k]) ?></button><?php } ?></div>
    </div>
    <datalist id="gpClients"><?php $gpChoices = $gpClientTv ? GuestStore::choices($gpClientTv) : array(); foreach (count($gpChoices) ? array_keys($gpChoices) : $gpNames as $c) { ?><option value="<?= gp_h($c) ?>"></option><?php } ?></datalist>
    <?php } ?>
    <div class="table-responsive"><table class="gp-table" id="gpPosts">
    <thead><tr><?php if ($gpCanEdit) { ?><th class="gp-c"></th><?php }
        echo gp_sort_th('ID', 'id', 'desc', $gpSort, $gpSortUrl, $gpLang, 'gp-id') . gp_sort_th($gpLang['h_article'], 'title', 'asc', $gpSort, $gpSortUrl, $gpLang)
            . ($gpClientTv ? gp_sort_th($gpLang['h_client'], 'client', 'asc', $gpSort, $gpSortUrl, $gpLang) : '') . '<th>' . gp_h($gpLang['h_paid']) . '</th>'
            . gp_sort_th($gpLang['h_online'], 'online', 'desc', $gpSort, $gpSortUrl, $gpLang) . gp_sort_th($gpLang['h_until'], 'until', 'asc', $gpSort, $gpSortUrl, $gpLang)
            . ($gpHomeOn ? gp_sort_th($gpLang['h_home'], 'home', 'asc', $gpSort, $gpSortUrl, $gpLang) : '') ?><th></th></tr></thead>
    <tbody><?php foreach (array_slice($gpShown, ($gpPage - 1) * $gpPer, $gpPer, true) as $p) { ?>
        <tr data-doc="<?= $p['id'] ?>">
            <?php if ($gpCanEdit) { ?><td class="gp-c"><input type="checkbox" class="gp-check" name="gp_sel[]" value="<?= $p['id'] ?>" aria-label="<?= gp_h($p['title']) ?>" /></td><?php } ?>
<?php include $gpPath . 'includes/cells.php'; ?>
        </tr><?php } ?>
    </tbody></table></div>
    <?= gp_pages($gpCount, $gpPage, $gpList) ?>
    <?php } ?>
</form>
<?php foreach ($gpCanEdit ? $gpRemove->recent() : array() as $when => $docs) { ?>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card gp-undo">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" /><input type="hidden" name="gp_when" value="<?= (int)$when ?>" />
    <h3 class="gp-help-title"><?= gp_h(gp_ph($gpLang['undo_title'], array('date' => date('d/m/Y H:i', (int)$when)))) ?></h3>
    <ul class="gp-hosts"><?php foreach (array_slice($docs, 0, 20, true) as $id => $t) { ?><li><a href="index.php?a=27&amp;id=<?= $id ?>" target="main"><?= gp_h($t) ?></a> <span class="gp-info">(<?= $id ?>)</span> <?php if (count($docs) > 1) { ?><button class="gp-link" name="gp_undo" value="<?= $id ?>"><?= gp_h($gpLang['undo_one']) ?></button><?php } ?></li><?php } ?></ul>
    <div class="gp-buttons"><input type="hidden" name="gp_do" value="undo" /><button class="btn btn-sm btn-secondary" name="gp_undo" value="0"><i class="fa fa-undo"></i> <?= gp_h(gp_ph($gpLang['undo_all'], array('n' => count($docs)))) ?></button></div>
</form><?php } ?>
<?php } ?>
