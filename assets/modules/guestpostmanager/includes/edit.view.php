<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// what was agreed for one article
$p = $gpEdit;
$gpPaidIds = array_column($p['paid'], 'id');
$gpChoices = $gpClientTv ? GuestStore::choices($gpClientTv) : array();
$gpMulti = $gpClientTv && in_array($gpClientTv['type'], array('checkbox', 'listbox-multiple'), true);
$gpHasClient = $gpClientTv && count($gpStore->having($gpClientTv, array($p['id'])));
$gpNames = $gpClientTv ? array_unique($gpPosts->clients()) : array();
sort($gpNames);
$gpGoneLinks = count(array_filter($p['links'], function ($l) { return !$l['present']; }));
?>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpEdit">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" /><input type="hidden" name="gp_doc" value="<?= $p['id'] ?>" />
    <h2><?= gp_h($p['title']) ?> <span class="gp-info">(<?= $p['id'] ?>)</span></h2>
    <?php if (count($p['flags'])) { ?><div class="gp-warnbox"><?php foreach ($p['flags'] as $f) { ?><div><?= gp_h($gpLang['fl_' . (gp_flag($p, $f)) . '_t']) ?></div><?php } ?></div><?php } ?>
    <div class="gp-form">
        <?php if ($gpHasClient && !$gpMulti) { ?><div class="gp-field"><label for="gpClient"><?= gp_h($gpLang['h_client']) ?></label>
            <input type="hidden" name="gp_client_was" value="<?= gp_h($p['client']) ?>" />
            <?php if (count($gpChoices)) { ?><select id="gpClient" name="gp_client" class="form-control"><option value=""></option><?php foreach ($gpChoices + ($p['client'] !== '' ? array($p['client'] => $p['client']) : array()) as $v => $n) { ?><option value="<?= gp_h($v) ?>"<?= (string)$v === $p['client'] ? ' selected' : '' ?>><?= gp_h($n) ?></option><?php } ?></select>
            <?php } else { ?><input type="text" id="gpClient" name="gp_client" class="form-control" value="<?= gp_h($p['client']) ?>" list="gpClients" autocomplete="off" /><datalist id="gpClients"><?php foreach ($gpNames as $c) { ?><option value="<?= gp_h($c) ?>"></option><?php } ?></datalist><?php } ?>
            <span class="gp-info"><?= gp_h(gp_ph($gpLang['client_t'], array('tv' => $gpClientTv['name']))) ?></span></div>
        <?php } elseif ($gpClientTv) { ?><div class="gp-field"><span class="gp-label"><?= gp_h($gpLang['h_client']) ?></span><?= gp_h($p['client']) ?>
            <span class="gp-info"><?= gp_h(gp_ph($gpLang[$gpMulti ? 'client_multi' : 'client_notv'], array('tv' => $gpClientTv['name']))) ?></span></div><?php } ?>
        <div class="gp-field"><label for="gpInvoice"><?= gp_h($gpLang['invoice_n']) ?></label>
            <input type="text" id="gpInvoice" name="gp_invoice" class="form-control" maxlength="180" placeholder="<?= gp_h($gpLang['ph_invoice']) ?>" value="<?= gp_h($p['invoice']) ?>" /></div>
        <div class="gp-field"><label for="gpPrice"><?= gp_h($gpLang['x_price']) ?></label>
            <input type="text" id="gpPrice" name="gp_price" class="form-control" inputmode="decimal" maxlength="20" autocomplete="off" value="<?= gp_h(gp_money($p['price'], $gpLang, true)) ?>" />
            <span class="gp-info"><?= gp_h($gpLang['price_t']) ?></span></div>
        <div class="gp-field"><label for="gpStart"><?= gp_h($gpLang['start']) ?></label>
            <input type="date" id="gpStart" name="gp_start" class="form-control" value="<?= gp_h($p['start']) ?>" />
            <span class="gp-info"><?= gp_h($p['online'] !== '' ? gp_ph($gpLang['start_t'], array('date' => gp_date($p['online']))) : $gpLang['start_none']) ?></span></div>
        <div class="gp-field"><label for="gpMonths"><?= gp_h($gpLang['months']) ?></label>
            <input type="number" id="gpMonths" name="gp_months" class="form-control" min="0" max="600" value="<?= $p['months'] < 0 ? 0 : $p['months'] ?>"<?= $p['months'] < 0 ? ' readonly' : '' ?> />
            <label class="gp-check-label"><input type="checkbox" name="gp_forever" id="gpForever" value="1"<?= $p['months'] < 0 ? ' checked' : '' ?> /> <?= gp_h($gpLang['forever']) ?></label>
            <span class="gp-info"><span id="gpUntil" data-text="<?= gp_h($gpLang['until_is']) ?>"></span><?= $p['agreed'] ? '' : ' ' . gp_h($gpLang['proposed_t']) ?></span></div>
        <div class="gp-field"><label for="gpHomeStart"><?= gp_h($gpLang['homestart']) ?></label>
            <input type="date" id="gpHomeStart" name="gp_homestart" class="form-control" value="<?= gp_h($p['homestart']) ?>" /></div>
        <div class="gp-field"><label for="gpHomeDays"><?= gp_h($gpLang['homedays']) ?></label>
            <input type="number" id="gpHomeDays" name="gp_homedays" class="form-control" min="0" max="3650" value="<?= $p['homeagreed'] || $p['homedays'] > 0 ? $p['homedays'] : '' ?>" placeholder="<?= gp_h($gpLang['homedays_none']) ?>" />
            <span class="gp-info"><span id="gpHomeUntil" data-text="<?= gp_h($gpLang['until_is']) ?>"></span> <?= gp_h(count($p['home']) ? gp_ph($gpLang['home_now'], array('tv' => implode(', ', $p['home']))) : (count(GuestPosts::positions($gpCfg['home_tvs'])) ? $gpLang['home_not'] : $gpLang['home_unset'])) ?> <?= gp_h($gpLang['homedays_t']) ?></span></div>
        <div class="gp-field gp-all"><label><input type="checkbox" id="gpMention" name="gp_mention" value="1"<?= $p['mention'] ? ' checked' : '' ?> /> <?= gp_h($gpLang['mention_field']) ?></label>
            <span class="gp-info"><?= gp_h($gpLang['mention_t']) ?></span></div>
        <div class="gp-field gp-all"><span class="gp-label"><?= gp_h($gpLang['paid_which']) ?></span>
            <?php if (!count($p['links'])) { ?><p><?= gp_h($gpLang['fl_nolink_t']) ?></p><?php } else { ?>
            <input type="hidden" name="gp_links_shown" value="<?= implode(',', $gpPaidIds) ?>" />
            <ul class="gp-hosts" id="gpPaid"><?php foreach ($p['links'] as $l) { ?><li><label><input type="checkbox" name="gp_link[]" value="<?= $l['id'] ?>"<?= in_array($l['id'], $gpPaidIds, true) ? ' checked' : '' ?> /> <b<?= $l['present'] ? '' : ' class="gp-lost"' ?>><?= gp_h($l['host']) ?></b></label> <?= $l['present'] ? gp_rel($l, $gpLang) . ' ' . gp_answer($l, $gpLang) : '<span class="gp-badge gp-flag">' . gp_h(gp_ph($gpLang['lost_on'], array('date' => date('d/m/Y', (int)$l['lost'])))) . '</span>' ?> <span><?= gp_h($l['label']) ?></span><small class="gp-url"><?= gp_h($l['url']) ?></small></li><?php } ?></ul>
            <span class="gp-info"><?= gp_h($gpLang['paid_t']) ?></span>
            <?php if ($gpGoneLinks) { ?><label class="gp-check-label"><input type="checkbox" name="gp_forget" value="1" /> <?= gp_h($gpLang['forget']) ?></label><?php }} ?></div>
        <?php if ($gpCfg['dofollow']) { ?><div class="gp-field gp-all"><label><input type="checkbox" id="gpRelok" name="gp_relok" value="1"<?= $p['relok'] ? ' checked' : '' ?> /> <?= gp_h($gpLang['relok']) ?></label><input type="hidden" name="gp_relok_shown" value="1" />
            <span class="gp-info"><?= gp_h($gpLang['relok_t']) ?></span></div><?php } ?>
        <div class="gp-field gp-all"><label for="gpNote"><?= gp_h($gpLang['note']) ?></label>
            <textarea id="gpNote" name="gp_note" class="form-control"><?= gp_h($p['note']) ?></textarea></div>
        <div class="gp-field gp-all"><label><input type="checkbox" name="gp_closed" value="1"<?= $p['closed'] ? ' checked' : '' ?> /> <?= gp_h($gpLang['close_field']) ?></label></div>
    </div>
    <div class="gp-buttons">
        <button class="btn btn-primary" name="gp_do" value="save"><i class="fa fa-floppy-o"></i> <?= gp_h($gpLang['save']) ?></button>
        <a class="btn btn-secondary" href="<?= gp_h($gpHere) ?>"><?= gp_h($gpLang['cancel']) ?></a>
        <a class="btn btn-secondary" href="index.php?a=27&amp;id=<?= $p['id'] ?>" target="main"><i class="fa fa-pencil"></i> <?= gp_h($gpLang['edit_article']) ?></a>
    </div>
</form>
