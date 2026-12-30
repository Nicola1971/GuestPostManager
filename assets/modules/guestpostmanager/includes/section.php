<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// folders of the site and years; $gpSecItems: docid => array(how many, how many to look at)
$gpTree = $gpSections->tree($gpSecItems);
$gpYears = $gpSections->years(array_keys($gpSecItems));
$gpSecNames = array();
foreach ($gpTree as $f) {
    if (in_array($f[0], $gpSections->folders, true)) {
        $gpSecNames[] = $gpSections->name($f[0]);
    }
} ?>
        <div class="gp-field gp-wide"><span class="gp-label" id="gpSecLabel"><?= gp_h($gpLang['sec']) ?></span>
            <details class="gp-pick" id="gpSec">
                <summary class="form-control" aria-labelledby="gpSecLabel gpSecNow"><span id="gpSecNow"><?= gp_h(count($gpSecNames) ? implode(', ', $gpSecNames) : $gpLang['sec_all']) ?></span></summary>
                <div class="gp-pick-box">
                    <input type="search" id="gpSecFind" class="form-control" placeholder="<?= gp_h($gpLang['sec_find']) ?>" aria-label="<?= gp_h($gpLang['sec_find']) ?>" autocomplete="off" />
                    <p class="gp-info"><?= gp_h($gpLang['sec_hint']) ?></p>
                    <div class="gp-pick-list"><?php foreach ($gpTree as $f) { ?><label style="padding-left:<?= 4 + min($f[2], 8) * 18 ?>px" title="<?= gp_h(($f[5] !== '' ? $f[5] . ' / ' : '') . $f[1]) ?>"><input type="checkbox" name="gp_sec[]" value="<?= $f[0] ?>"<?= in_array($f[0], $gpSections->folders, true) ? ' checked' : '' ?> /> <span><?= gp_h($f[1]) ?> <span class="gp-info">(<?= $f[0] ?>)</span><?php if ($f[5] !== '') { ?><small><?= gp_h($f[5]) ?></small><?php } ?></span><b<?= $f[4] ? '' : ' class="gp-zero"' ?>><?= $f[4] ?> / <?= $f[3] ?></b></label><?php }
                    if (!count($gpTree)) { ?><p><?= gp_h($gpLang['sec_none']) ?></p><?php } ?></div>
                    <div class="gp-buttons"><button type="submit" class="btn btn-primary" id="gpSecGo"><i class="fa fa-check"></i> <?= gp_h($gpLang['sec_go']) ?></button></div>
                </div>
            </details></div>
        <?php foreach (array('yf' => $gpSections->from, 'yt' => $gpSections->to) as $k => $now) { ?><div class="gp-field"><label for="gp_<?= $k ?>"><?= gp_h($gpLang['f_' . $k]) ?></label>
            <select id="gp_<?= $k ?>" name="gp_<?= $k ?>" class="form-control" title="<?= gp_h($gpLang['y_t']) ?>" onchange="this.form.submit()"><option value=""><?= gp_h($gpLang['y_any']) ?></option>
            <?php foreach ($gpYears as $y) { ?><option value="<?= $y ?>"<?= $y === $now ? ' selected' : '' ?>><?= $y ?></option><?php } ?></select></div>
        <?php }
        if ($gpSections->on()) { ?><div class="gp-field gp-wide"><span class="gp-label">&nbsp;</span><a class="btn btn-secondary" id="gpSecOff" href="<?= gp_h($gpPlain . '&gp_tab=' . $gpTab . ($gpHasStates ? '&gp_state=' . $gpF['state'] : '') . '&gp_q=' . rawurlencode($gpF['q'])) ?>"><i class="fa fa-times"></i> <?= gp_h($gpLang['sec_off']) ?></a></div><?php } ?>
