<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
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
    <nav class="gp-sum" aria-label="<?= gp_h($gpLang['f_state']) ?>"><?php foreach ($gpNumbers as $s => $n) { ?><a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=' . $s) ?>" data-state="<?= $s ?>" title="<?= gp_h($gpLang['t_posts_' . $s]) ?>"<?= $s === $gpF['state'] ? ' class="gp-sum-on" aria-current="true"' : '' ?>><?= gp_h($gpLang['s_posts_' . $s]) ?> <b><?= $n ?></b></a><?php } ?></nav>
    <form method="get" action="index.php" class="gp-filters gp-filters-7">
        <?php $gpHidden(array('gp_tab' => 'posts', 'gp_state' => $gpF['state'], 'gp_sort' => $gpF['sort'])); ?>
        <div class="gp-field gp-wide"><label for="gpQ"><?= gp_h($gpLang['f_search']) ?></label>
            <input type="search" id="gpQ" name="gp_q" class="form-control" value="<?= gp_h($gpF['q']) ?>" placeholder="<?= gp_h($gpLang['ph_posts']) ?>" /></div>
        <div class="gp-field"><span class="gp-label">&nbsp;</span><button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> <?= gp_h($gpLang['search']) ?></button></div>
<?php include $gpPath . 'includes/section.php'; ?>
    </form>
    <div class="gp-resetline"><?= $gpOnLine() ?></div>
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
        <span class="gp-right"><span id="gpShown"><?= gp_h($gpLang['shown']) ?>: <b><?= $gpTotal ?></b> / <?= count($gpPart) ?></span></span>
    </div>
    <div class="gp-bulk">
        <label for="gpWhat"><?= gp_h($gpLang['bulk']) ?></label>
        <select id="gpWhat" class="form-control"><?php foreach ($gpClientTv ? array('set_client', 'set_months', 'extend') : array('set_months', 'extend') as $k) { ?><option value="<?= $k ?>"><?= gp_h($gpLang['b_' . $k]) ?></option><?php } ?></select>
        <input type="text" name="gp_value" id="gpValue" class="form-control" list="gpClients" aria-label="<?= gp_h($gpLang['bulk_value']) ?>" data-months="<?= gp_h($gpLang['ph_months']) ?>" data-client="<?= gp_h($gpLang['ph_client']) ?>" />
        <button class="btn btn-secondary" name="gp_do" id="gpBulkGo" value="set_client" data-sel disabled><?= gp_h($gpLang['apply']) ?></button>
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
            <td class="gp-id"><?= $p['id'] ?></td>
            <td><a href="index.php?a=27&amp;id=<?= $p['id'] ?>" target="main"><b><?= gp_h($p['title']) ?></b></a>
                <small><?= gp_h(implode(', ', array_map(function ($k) use ($gpLang) { return $gpLang['kind_' . $k]; }, $p['kinds']))) ?><?= $p['draft'] ? ' &middot; ' . gp_h($gpLang['draft']) : '' ?><?= $p['invoice'] !== '' ? ' &middot; ' . gp_h($p['invoice']) : '' ?></small>
                <?php if (count($p['flags']) || $p['closed']) { ?><div class="gp-badges"><?php if ($p['closed']) { ?><span class="gp-badge gp-ok"><?= gp_h($gpLang['closed']) ?></span><?php }
                foreach ($p['flags'] as $f) { $k = $f === 'missing' && $p['nolink'] ? 'nolink' : ($f === 'offline' && $p['deleted'] ? 'deleted' : $f); ?><span class="gp-badge<?= in_array($f, array('missing', 'offline'), true) ? ' gp-flag' : '' ?>" data-flag="<?= $f ?>" title="<?= gp_h($gpLang['fl_' . $k . '_t']) ?>"><?= gp_h($gpLang['fl_' . $k]) ?></span><?php } ?></div><?php } ?></td>
            <?php if ($gpClientTv) { ?><td><?php if ($p['client'] !== '') { ?><a href="<?= gp_h($gpUrl . '&gp_tab=posts&gp_state=all&gp_q=' . rawurlencode($p['client'])) ?>"><?= gp_h($p['client']) ?></a><?php } else { ?><span class="gp-info"><?= gp_h($gpLang['unknown']) ?></span><?php } ?></td><?php } ?>
            <td><ul class="gp-hosts"><?php foreach (array_slice($p['paid'], 0, 5) as $l) { ?><li<?= $l['present'] ? '' : ' class="gp-lostrow"' ?>><?php if (gp_web(preg_replace('~^//~', 'https://', $l['url'])) !== '') { ?><a class="<?= $l['present'] ? '' : 'gp-lost' ?>" href="<?= gp_h(preg_replace('~^//~', 'https://', $l['url'])) ?>" target="_blank" rel="noopener noreferrer" title="<?= gp_h($l['url']) ?>"><?= gp_h($l['host']) ?></a><?php } ?> <?= $l['present'] ? gp_rel($l, $gpLang) : '' ?><small><?= gp_h($l['label']) ?><?= $l['present'] ? '' : ' ' . gp_h(gp_ph($gpLang['lost_on'], array('date' => date('d/m/Y', (int)$l['lost'])))) ?></small></li><?php }
                if (count($p['paid']) > 5) { ?><li class="gp-info"><?= gp_h(gp_ph($gpLang['more'], array('n' => count($p['paid']) - 5))) ?></li><?php } ?></ul></td>
            <td class="gp-date"><?= $p['start'] !== '' ? gp_date($p['start']) : '&ndash;' ?></td>
            <td class="gp-date"><?php if ($p['draft']) { echo '&ndash;'; } else { ?><?= $p['until'] === '' ? gp_h($gpLang['forever']) : gp_date($p['until']) ?><small><?= gp_h($p['until'] === '' ? '' : gp_months($p['months'], $gpLang)) ?><?php if (!$p['agreed']) { ?> <span class="gp-proposed" title="<?= gp_h($gpLang['proposed_t']) ?>">(<?= gp_h($gpLang['proposed']) ?>)</span><?php } ?></small><?php } ?></td>
            <?php if ($gpHomeOn) { ?><td class="gp-date"><?php if (count($p['home'])) { ?><i class="fa fa-home" title="<?= gp_h(implode(', ', $p['home'])) ?>"></i> <?= $p['homeuntil'] !== '' ? gp_h(gp_ph($gpLang['home_until'], array('date' => gp_date($p['homeuntil'])))) : gp_h($gpLang['yes']) ?><small><?= gp_h(implode(', ', $p['home'])) ?><?= $p['homeagreed'] ? '' : ' (' . gp_h($gpLang['proposed']) . ')' ?></small><?php } elseif ($p['homeagreed'] && $p['homeuntil'] !== '') { ?><small><?= gp_h(gp_ph($gpLang[$p['homeuntil'] < $gpToday ? 'home_done' : 'home_until'], array('date' => gp_date($p['homeuntil'])))) ?></small><?php } ?></td><?php } ?>
            <td class="gp-actions">
                <?php if (!$p['deleted']) { ?><a class="btn btn-sm btn-secondary" href="<?= gp_h(gp_page_url($p['id'], $p['published'], count($p['paid']) && $p['paid'][0]['present'] ? $p['paid'][0]['label'] : '')) ?>" target="_blank" rel="noopener"><i class="fa fa-eye"></i> <?= gp_h($gpLang['page']) ?></a><?php } ?>
                <?php if ($gpCanEdit) { ?><a class="btn btn-sm btn-primary gp-open" href="<?= gp_h($gpHere . '&gp_edit=' . $p['id']) ?>"><i class="fa fa-pencil"></i> <?= gp_h($gpLang['agreement']) ?></a><?php } ?>
            </td>
        </tr><?php } ?>
    </tbody></table></div>
    <?= gp_pages($gpCount, $gpPage, $gpList) ?>
    <?php } ?>
</form>
<?php } ?>
