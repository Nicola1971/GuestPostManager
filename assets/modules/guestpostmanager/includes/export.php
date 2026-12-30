<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// columns ($gpExCols, $gpChosen) and formats of the export, inside the form of the list ?>
    <div class="gp-export" id="gpExport" hidden>
        <p class="gp-info"><?= gp_h($gpLang[$gpTab === 'links' ? 'export_links_t' : 'export_t']) ?></p>
        <div class="gp-cols"><?php foreach ($gpExCols as $k => $n) { ?><label><input type="checkbox" name="gp_cols[]" value="<?= $k ?>"<?= in_array($k, $gpChosen, true) ? ' checked' : '' ?> /> <?= gp_h($n) ?></label><?php } ?></div>
        <div class="gp-buttons"><?php foreach (GuestExport::formats() as $k) { ?><button class="btn btn-secondary" name="gp_do" value="export_<?= $k ?>"><i class="fa fa-file-<?= $k === 'pdf' ? 'pdf' : ($k === 'xlsx' ? 'excel' : 'text') ?>-o"></i> <?= gp_h($gpLang['as_' . $k]) ?></button><?php } ?></div>
    </div>
