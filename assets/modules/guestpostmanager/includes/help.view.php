<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
$gpMailTo = GuestMail::addresses($gpCfg['mail_to']);
$gpMailOn = count($gpStore->rows('SELECT id FROM ' . $gpStore->table('site_plugins') . " WHERE disabled=0 AND plugincode LIKE '%guestpostmanager/includes/reminder.php%'")) > 0;
?>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card" id="gpMail">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
    <h3 class="gp-help-title"><?= gp_h($gpLang['mail_h']) ?></h3>
    <p><?= gp_h(!count($gpMailTo) ? $gpLang[$gpCfg['mail_to'] === '' ? 'mail_off' : 'mail_bad'] : ($gpMailOn ? gp_ph($gpLang['mail_on'], array('to' => implode(', ', $gpMailTo))) : $gpLang['mail_noplugin'])) ?></p>
    <p class="gp-info"><?= gp_h($gpLang['mail_t']) ?> <?= gp_h($gpLang[$gpCfg['mail_home'] ? 'mail_home_on' : 'mail_home_off']) ?><?= !empty($gpOpt['mail_sent']) ? ' ' . gp_h(gp_ph($gpLang['mail_last'], array('date' => date('d/m/Y H:i', (int)$gpOpt['mail_sent'])))) : '' ?></p>
    <?php if (count($gpMailTo) && $gpCanEdit) { ?><div class="gp-buttons"><button class="btn btn-secondary" name="gp_do" value="mail_test"><i class="fa fa-envelope-o"></i> <?= gp_h($gpLang['mail_test']) ?></button></div><?php } ?>
</form>
<div class="gp-card"><?php foreach (array('help_start', 'help_dates', 'help_links', 'help_setup') as $b) { ?><h3 class="gp-help-title"><?= gp_h($gpLang[$b . '_h']) ?></h3>
<ul class="gp-help"><?php foreach ($gpLang[$b] as $line) { ?><li><?= gp_h(gp_ph($line, array('tv' => $gpCfg['mark_tv'], 'client' => $gpCfg['client_tv'], 'keep' => gp_months($gpCfg['keep_months'], $gpLang), 'list' => gp_months($gpCfg['list_months'], $gpLang), 'home' => $gpCfg['home_days'], 'warn' => $gpCfg['warn_days']))) ?></li><?php } ?></ul><?php } ?></div>
