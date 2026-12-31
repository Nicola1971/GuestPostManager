<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// articles with links to other sites, to find the guest posts that are not marked
include $gpPath . 'includes/found.php';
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
    <nav class="gp-sum" aria-label="<?= gp_h($gpLang['f_state']) ?>"><?php foreach ($gpStates['links'] as $s) { ?><a href="<?= gp_h($gpUrl . '&gp_tab=links&gp_state=' . $s) ?>" data-state="<?= $s ?>" title="<?= gp_h($gpLang['t_links_' . $s]) ?>"<?= $s === $gpF['state'] ? ' class="gp-sum-on" aria-current="true"' : '' ?>><?= gp_h($gpLang['s_links_' . $s]) ?> <b><?= count(array_filter($gpPart, function ($a) use ($gpIs, $s) { return $gpIs($a, $s); })) ?></b></a><?php } ?></nav>
    <?= gp_chosen('links', $gpF['state'], $gpLang) ?>
    <form method="get" action="index.php" class="gp-filters gp-filters-7">
        <?php $gpHidden(array('gp_tab' => 'links', 'gp_state' => $gpF['state'], 'gp_sort' => $gpF['sort'])); ?>
        <div class="gp-field gp-wide"><label for="gpQ"><?= gp_h($gpLang['f_search']) ?></label>
            <input type="search" id="gpQ" name="gp_q" class="form-control" value="<?= gp_h($gpF['q']) ?>" placeholder="<?= gp_h($gpLang['ph_links']) ?>" /></div>
        <div class="gp-field"><span class="gp-label">&nbsp;</span><button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= gp_h($gpLang['search']) ?></button></div>
<?php include $gpPath . 'includes/section.php'; ?>
    </form>
    <div class="gp-resetline"><?= $gpOnLine() ?>
        <?php if ($gpCanEdit && $gpTotal && in_array($gpF['state'], array('no', 'again'), true) && GuestCheck::ready()) { $gpLast = 0; foreach ($gpShown as $a) { foreach ($a['links'] as $l) { $gpLast = max($gpLast, (int)$l['checkedon']); } } ?>
        <span class="gp-info gp-checkline" id="gpCheckText" data-run="<?= gp_h($gpLang['check_run']) ?>" data-end="<?= gp_h($gpLang['check_end']) ?>" data-net="<?= gp_h($gpLang['check_net']) ?>" aria-live="polite"><?= gp_h($gpLast ? gp_ph($gpLang['check_last'], array('date' => date('d/m/Y H:i', $gpLast))) : $gpLang['check_never']) ?></span>
        <button type="button" class="btn btn-sm btn-secondary" id="gpCheck" data-url="<?= gp_h($gpHere) ?>" data-token="<?= gp_h($gpToken) ?>" data-now="<?= time() ?>" title="<?= gp_h($gpLang['check_list_t']) ?>"><i class="fa fa-heartbeat"></i> <?= gp_h($gpLang['check']) ?></button><?php } ?></div>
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
        <button class="btn btn-secondary" name="gp_do" value="remove" data-sel disabled title="<?= gp_h($gpLang['a_remove_links_t']) ?>"><i class="fa fa-chain-broken"></i> <?= gp_h($gpLang['a_remove']) ?></button>
        <?php include $gpPath . 'includes/checks.php'; ?>
        <button type="button" class="btn btn-secondary" id="gpExportOpen" aria-expanded="false" aria-controls="gpExport"><i class="fa fa-download"></i> <?= gp_h($gpLang['export']) ?></button>
        <span class="gp-right"><span id="gpShown"><?= gp_h($gpLang['shown']) ?>: <b><?= $gpTotal ?></b> / <?= count($gpPart) ?></span></span>
    </div>
    <?php $gpExCols = GuestExport::linkColumns($gpLang); $gpChosen = isset($gpOpt['exportlinks_' . $gpUser]) ? explode(' ', $gpOpt['exportlinks_' . $gpUser]) : GuestExport::linkDefaults(); include $gpPath . 'includes/export.php'; } ?>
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
                <li id="gpLink<?= $l['id'] ?>"><a href="<?= gp_h(preg_replace('~^//~', 'https://', $l['url'])) ?>" target="_blank" rel="noopener noreferrer" title="<?= gp_h($l['url']) ?>"><?= gp_h($l['host']) ?></a> <?= gp_rel($l, $gpLang) . ' ' . gp_answer($l, $gpLang) ?> <span class="gp-info" title="<?= gp_h($gpLang['used_t']) ?>"><?= gp_h(gp_ph($gpLang[$gpUsed[$l['host']] === 1 ? 'used_one' : 'used'], array('n' => $gpUsed[$l['host']]))) ?></span>
                    <?php if ($gpCanEdit) { ?><button type="button" class="gp-link" data-ignore="<?= gp_h($l['host']) ?>" title="<?= gp_h($gpLang['a_ignore_t']) ?>"><?= gp_h($gpLang['a_ignore']) ?></button><?php } ?>
                    <small><?= gp_h($l['label'] !== '' ? $l['label'] : $gpLang['nolabel']) ?></small><?= gp_again($l, $a['id'], $gpCanEdit, 'gpForm', $gpLang) ?><?php if ($gpCanEdit) { ?> <button class="gp-link" name="gp_do" value="remove:<?= $a['id'] ?>:<?= $l['id'] ?>" title="<?= gp_h($gpLang['rm_one_t']) ?>"><?= gp_h($gpLang['rm_one']) ?></button><?php } ?></li><?php } ?></ul><?= count($a['links']) > 6 ? '</details>' : '' ?></td>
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
<?php include $gpPath . 'includes/undo.php'; ?>
