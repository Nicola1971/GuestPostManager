<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// links of the selected articles: check now, all right, to check again
if (GuestCheck::ready()) { ?><button type="button" class="btn btn-secondary" id="gpCheckSel" data-sel disabled data-url="<?= gp_h($gpHere) ?>" data-token="<?= gp_h($gpToken) ?>" data-now="<?= time() ?>" title="<?= gp_h($gpLang['a_check_t']) ?>"><i class="fa fa-heartbeat"></i> <?= gp_h($gpLang['a_check']) ?></button>
        <?php } ?><button class="btn btn-secondary" name="gp_do" value="fine" data-sel disabled title="<?= gp_h($gpLang['fine_set_t']) ?>"><i class="fa fa-thumbs-o-up"></i> <?= gp_h($gpLang['fine_set']) ?></button>
        <?php if ($gpTab === 'posts') { ?><button class="btn btn-secondary" name="gp_do" value="again" data-sel disabled title="<?= gp_h($gpLang['a_again_t']) ?>"><i class="fa fa-flag-o"></i> <?= gp_h($gpLang['a_again']) ?></button>
        <?php } ?><span class="gp-info" id="gpCheckSelText" data-run="<?= gp_h($gpLang['check_run']) ?>" data-end="<?= gp_h($gpLang['check_end']) ?>" data-net="<?= gp_h($gpLang['check_net']) ?>" aria-live="polite"></span>
