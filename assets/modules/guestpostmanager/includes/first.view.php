<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// tabs "Find" and "Sites", until the first search ?>
<div class="gp-card" id="gpFirst">
    <h2><?= gp_h($gpLang['first_title']) ?></h2>
    <p><?= gp_h($gpLang['first_text']) ?></p>
    <?php if ($gpCanEdit) { ?><form method="post" action="<?= gp_h($gpUrl . '&gp_tab=links') ?>" class="gp-buttons">
        <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" />
        <button class="btn btn-primary" name="gp_do" value="scan"><i class="fa fa-search"></i> <?= gp_h($gpLang['first_run']) ?></button>
    </form><?php } ?>
</div>
