<?php if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) { die('No direct access'); }
// the last links taken away, to put them back: in the guest posts and in "Find"
?>
<?php foreach ($gpCanEdit ? $gpRemove->recent() : array() as $when => $docs) { ?>
<form method="post" action="<?= gp_h($gpHere) ?>" class="gp-card gp-undo">
    <input type="hidden" name="gp_token" value="<?= gp_h($gpToken) ?>" /><input type="hidden" name="gp_when" value="<?= (int)$when ?>" />
    <h3 class="gp-help-title"><?= gp_h(gp_ph($gpLang['undo_title'], array('date' => date('d/m/Y H:i', (int)$when)))) ?></h3>
    <ul class="gp-hosts"><?php foreach (array_slice($docs, 0, 20, true) as $id => $t) { ?><li><a href="index.php?a=27&amp;id=<?= $id ?>" target="main"><?= gp_h($t) ?></a> <span class="gp-info">(<?= $id ?>)</span> <?php if (count($docs) > 1) { ?><button class="gp-link" name="gp_undo" value="<?= $id ?>"><?= gp_h($gpLang['undo_one']) ?></button><?php } ?></li><?php } ?></ul>
    <div class="gp-buttons"><input type="hidden" name="gp_do" value="undo" /><button class="btn btn-sm btn-secondary" name="gp_undo" value="0"><i class="fa fa-undo"></i> <?= gp_h(gp_ph($gpLang['undo_all'], array('n' => count($docs)))) ?></button></div>
</form><?php } ?>
