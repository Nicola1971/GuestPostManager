<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
?>
<div class="gp-card"><?php foreach (array('help_start', 'help_dates', 'help_links', 'help_setup') as $b) { ?><h3 class="gp-help-title"><?= gp_h($gpLang[$b . '_h']) ?></h3>
<ul class="gp-help"><?php foreach ($gpLang[$b] as $line) { ?><li><?= gp_h(gp_ph($line, array('tv' => $gpCfg['mark_tv'], 'client' => $gpCfg['client_tv'], 'keep' => gp_months($gpCfg['keep_months'], $gpLang), 'list' => gp_months($gpCfg['list_months'], $gpLang), 'home' => $gpCfg['home_days'], 'warn' => $gpCfg['warn_days']))) ?></li><?php } ?></ul><?php } ?></div>
