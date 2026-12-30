<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// preview of the links to take away
$gpAll = $gpPosts->all();
$gpPlan = $gpRemove->plan(isset($_SESSION['guestpostmanager_remove']) ? (array)$_SESSION['guestpostmanager_remove'] : array(), $gpAll);
$gpEarly = count(array_filter(array_keys($gpPlan['docs']), function ($id) use ($gpAll) { return $gpAll[$id]['running']; }));
?>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpRemove">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <h2><?= gp_h($gpLang['rm_title']) ?></h2>
    <p><?= gp_h($gpLang[count($gpPlan['docs']) ? 'rm_intro' : 'rm_nothing']) ?></p>
    <?php if ($gpEarly) { ?><p class="gp-warnbox" id="gpEarly"><?= gp_h(gp_ph($gpLang['rm_early'], array('n' => $gpEarly))) ?></p><?php }
    if ($gpPlan['more']) { ?><p class="gp-warnbox"><?= gp_h(gp_ph($gpLang['rm_more'], array('n' => $gpPlan['more']))) ?></p><?php }
    foreach ($gpPlan['docs'] as $id => $d) { $p = $gpAll[$id]; ?>
    <fieldset class="gp-cv-doc" data-doc="<?= $id ?>"><legend><?= gp_h($p['title']) ?> <span class="gp-info">(<?= $id ?>)</span></legend>
        <input type="hidden" name="gp_hash[<?= $id ?>]" value="<?= gp_h($d['hash']) ?>" />
        <p><?= $p['client'] !== '' ? gp_h($p['client']) . ' &middot; ' : '' ?><?= gp_h($p['closed'] ? $gpLang['closed'] : $gpLang['h_until'] . ': ' . ($p['until'] !== '' ? gp_date($p['until']) : $gpLang['forever'])) ?><?php if ($p['running']) { ?> <span class="gp-badge gp-flag"><?= gp_h($gpLang['rm_running']) ?></span><?php } ?></p>
        <?php foreach ($d['items'] as $i) { ?><div class="gp-cv-row"><code>…<?= gp_h($i['before']) ?><del class="gp-del"><?= gp_h($i['old']) ?></del> <ins class="gp-ins"><?= gp_h($i['new']) ?></ins><?= gp_h($i['after']) ?>…</code></div><?php } ?>
    </fieldset><?php }
    if (count($gpPlan['skipped'])) { ?><h3 class="gp-help-title"><?= gp_h($gpLang['rm_skipped']) ?></h3><ul class="gp-help"><?php foreach ($gpPlan['skipped'] as $id => $why) { ?><li><?= gp_h($gpAll[$id]['title'] . ' (' . $id . '): ' . $gpLang[$why]) ?></li><?php } ?></ul><?php } ?>
    <div class="gp-buttons"><?php if (count($gpPlan['docs'])) { ?><button class="btn btn-danger" name="gp_do" value="remove_do"><i class="fa fa-chain-broken"></i> <?= gp_h($gpLang['rm_do']) ?></button><?php } ?>
        <a class="btn btn-secondary" href="<?= gp_h($gpHere) ?>"><?= gp_h($gpLang['cancel']) ?></a></div>
</form>
