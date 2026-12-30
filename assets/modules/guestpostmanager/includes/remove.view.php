<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// preview of the links to take away: those of the client, or in "Find" the ones the person leaves ticked
$gpAsk = isset($_SESSION['guestpostmanager_remove']['docs']) ? $_SESSION['guestpostmanager_remove'] : array('docs' => array(), 'link' => 0);
$gpAll = $gpPosts->all();
$gpFind = $gpTab === 'links';
$gpTicked = array();
if ($gpFind) {
    include $gpPath . 'includes/found.php';
    $gpUrls = array();
    foreach ($gpAsk['docs'] as $id) {
        $some = isset($gpArts[$id]) ? $gpArts[$id]['links'] : array();
        if ($gpAsk['link']) {
            $some = array_filter($some, function ($l) use ($gpAsk) { return $l['id'] === $gpAsk['link']; });
        }
        if (!count($some)) {
            continue;
        }
        // ticked at first: the links the search was about, or all of them
        $about = $gpAsk['link'] ? $some : array_filter($some, function ($l) use ($gpSite, $gpWords, $gpF) {
            return ($gpF['state'] !== 'again' || (int)$l['again']) && ($gpSite !== '' ? GuestLinks::inList($l['host'], array($gpSite => true)) : $gpWords === '' || strpos(gp_plain($l['url'] . "\n" . $l['label']), $gpWords) !== false);
        });
        $gpUrls[$id] = array_column($some, 'url');
        $gpTicked[$id] = array_flip(array_column(count($about) ? $about : $some, 'url'));
    }
} else {
    $gpUrls = GuestRemove::ofClient($gpAsk['docs'], $gpAll);
}
$gpPlan = $gpRemove->plan($gpUrls);
$gpTitle = function ($id) use ($gpAll, $gpFind, &$gpArts) { return $gpFind ? $gpArts[$id]['title'] : $gpAll[$id]['title']; };
$gpEarly = count(array_filter(array_keys($gpPlan['docs']), function ($id) use ($gpAll, $gpUrls) {
    return isset($gpAll[$id]) && $gpAll[$id]['running'] && count(array_intersect($gpUrls[$id], array_column($gpAll[$id]['paid'], 'url')));
}));
?>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpRemove">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <h2><?= gp_h($gpLang[$gpFind ? 'a_remove' : 'rm_title']) ?></h2>
    <p><?= gp_h($gpLang[!count($gpPlan['docs']) ? 'rm_nothing' : ($gpFind ? ($gpAsk['link'] ? 'rm_intro_one' : 'rm_intro_links') : 'rm_intro')]) ?></p>
    <?php if ($gpEarly) { ?><p class="gp-warnbox" id="gpEarly"><?= gp_h(gp_ph($gpLang['rm_early'], array('n' => $gpEarly))) ?></p><?php }
    if ($gpPlan['more']) { ?><p class="gp-warnbox" id="gpMore"><?= gp_h(gp_ph($gpLang['rm_more'], array('n' => $gpPlan['more']))) ?></p><?php }
    foreach ($gpPlan['docs'] as $id => $d) { $p = isset($gpAll[$id]) ? $gpAll[$id] : null; ?>
    <fieldset class="gp-cv-doc" data-doc="<?= $id ?>"><legend><?= gp_h($gpTitle($id)) ?> <span class="gp-info">(<?= $id ?>)</span></legend>
        <input type="hidden" name="gp_hash[<?= $id ?>]" value="<?= gp_h($d['hash']) ?>" />
        <?php if ($p) { ?><p><?= $p['client'] !== '' ? gp_h($p['client']) . ' &middot; ' : '' ?><?= gp_h($p['closed'] ? $gpLang['closed'] : $gpLang['h_until'] . ': ' . ($p['until'] !== '' ? gp_date($p['until']) : $gpLang['forever'])) ?><?php if ($p['running']) { ?> <span class="gp-badge gp-flag"><?= gp_h($gpLang['rm_running']) ?></span><?php } ?></p><?php }
        $gpBy = array();
        foreach ($d['items'] as $i) { $gpBy[$i['url']][] = $i; }
        foreach ($gpBy as $url => $items) { if ($gpFind && !$gpAsk['link']) { ?>
        <label class="gp-choice"><input type="checkbox" name="gp_pick[<?= $id ?>][]" value="<?= sha1($url) ?>"<?= isset($gpTicked[$id][$url]) ? ' checked' : '' ?> /> <b title="<?= gp_h($url) ?>"><?= gp_h(GuestLinks::host($url)) ?></b></label><?php } else { ?>
        <input type="hidden" name="gp_pick[<?= $id ?>][]" value="<?= sha1($url) ?>" /><?php }
        ?><div><?php foreach ($items as $i) { ?><div class="gp-cv-row"><code>…<?= gp_h($i['before']) ?><del class="gp-del"><?= gp_h($i['old']) ?></del> <ins class="gp-ins"><?= gp_h($i['new']) ?></ins><?= gp_h($i['after']) ?>…</code></div><?php } ?></div><?php } ?>
    </fieldset><?php }
    if (count($gpPlan['skipped'])) { ?><h3 class="gp-help-title"><?= gp_h($gpLang['rm_skipped']) ?></h3><ul class="gp-help"><?php foreach ($gpPlan['skipped'] as $id => $why) { ?><li><?= gp_h($gpTitle($id) . ' (' . $id . '): ' . $gpLang[$gpFind && $why === 'rm_none' ? 'rm_none_links' : $why]) ?></li><?php } ?></ul><?php } ?>
    <div class="gp-buttons"><?php if (count($gpPlan['docs'])) { ?><button class="btn btn-danger" name="gp_do" value="remove_do"><i class="fa fa-chain-broken"></i> <?= gp_h($gpLang['rm_do']) ?></button><?php } ?>
        <a class="btn btn-secondary" href="<?= gp_h($gpHere) ?>"><?= gp_h($gpLang['cancel']) ?></a></div>
</form>
