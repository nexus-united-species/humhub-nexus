<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use nexus\modules\agora\models\Einstellung;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;

/* @var $kreis Space */
/* @var $e Einstellung */
/* @var $darf bool */
?>
<div class="panel panel-default nx-agora">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'titel' => Texte::t('einst_titel'), 'knoepfe' => null]) ?>
        <?php if (!$darf) : ?><p class="nx-ag-warnung"><?= Html::encode(Texte::t('einst_nur_gruender')) ?></p><?php endif; ?>
        <?= Html::beginForm($kreis->createUrl('/nexus-agora/agora/einstellungen'), 'post') ?>
            <div class="mb-3">
                <label class="form-label" for="ag-warte"><?= Html::encode(Texte::t('einst_warte')) ?></label>
                <input id="ag-warte" class="form-control" style="max-width:8rem" type="number" min="0" max="365" name="proposalWaitDays" value="<?= (int)$e->proposalWaitDays ?>"<?= $darf ? '' : ' disabled' ?>>
                <p class="nx-ag-klein"><?= Html::encode(Texte::t('einst_warte_hilfe')) ?></p>
            </div>
            <div class="mb-3">
                <label class="form-label" for="ag-bg"><?= Html::encode(Texte::t('einst_buergen')) ?></label> <?= Hilfe::info('buergschaft') ?>
                <select id="ag-bg" class="form-select form-control" style="max-width:14rem" name="requiredVouches"<?= $darf ? '' : ' disabled' ?>>
                    <?php foreach ([0 => Texte::t('einst_buergen_keine'), 1 => '1', 2 => '2', 3 => '3'] as $wert => $text) : ?>
                        <option value="<?= $wert ?>"<?= (int)$e->requiredVouches === $wert ? ' selected' : '' ?>><?= Html::encode($text) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="nx-ag-klein"><?= Html::encode(Texte::t('einst_buergen_hilfe')) ?></p>
            </div>
            <?php if ($darf) : ?><button class="btn btn-primary" type="submit"><?= Html::encode(Texte::t('speichern')) ?></button><?php endif; ?>
            <?= Html::a(Html::encode(Texte::t('zurueck')), $kreis->createUrl('/nexus-agora/agora/index'), ['class' => 'btn btn-light']) ?>
        <?= Html::endForm() ?>
    </div>
</div>
