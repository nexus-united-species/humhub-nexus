<?php

use humhub\helpers\Html;
use humhub\modules\user\models\User;
use nexus\modules\agora\controllers\AgoraController;
use nexus\modules\agora\services\Buergen;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;
use yii\helpers\Url;

/* @var $person User */
/* @var $eigenes bool */
/* @var $bestaetigt bool */
/* @var $anzahl int */
$meldung = Yii::$app->session->getFlash(AgoraController::FLASH);
?>
<div class="panel panel-default nx-agora nx-ag-profil">
    <div class="panel-heading"><strong>🤝 <?= Html::encode(Texte::t('bg_titel')) ?></strong> <span class="nx-ag"><?= Hilfe::info('buergschaft') ?></span></div>
    <div class="panel-body">
        <?php if (is_array($meldung) && ($meldung['text'] ?? '') !== '') : ?>
            <div class="nx-ag-meldung<?= !empty($meldung['fehler']) ? ' fehler' : '' ?>" role="status"><?= Html::encode($meldung['text']) ?></div>
        <?php endif; ?>
        <p class="nx-ag-klein" style="margin-top:0"><?= Html::encode($anzahl === 0 ? Texte::t('bg_noch_keine') : Buergen::anzeige($anzahl)) ?></p>
        <p class="nx-ag-klein"><?= Html::encode(Texte::t('bg_erklaerung')) ?></p>
        <?php if (!$eigenes) : ?>
            <?php if ($bestaetigt) : ?>
                <p><?= Html::encode(Texte::t('bg_du_hast')) ?></p>
                <?= Html::beginForm(Url::to(['/nexus-agora/buergschaft/zurueckziehen']), 'post', ['data-agora-frage' => Texte::t('bg_f_zurueck')]) ?>
                    <?= Html::hiddenInput('person', $person->id) ?><?= Html::hiddenInput('zurueck', Yii::$app->request->url) ?>
                    <button class="btn btn-light btn-sm" type="submit"><?= Html::encode(Texte::t('bg_zurueckziehen')) ?></button>
                <?= Html::endForm() ?>
            <?php else : ?>
                <?= Html::beginForm(Url::to(['/nexus-agora/buergschaft/bestaetigen']), 'post', ['data-agora-frage' => Texte::t('bg_dialog')]) ?>
                    <?= Html::hiddenInput('person', $person->id) ?><?= Html::hiddenInput('zurueck', Yii::$app->request->url) ?>
                    <button class="btn btn-primary btn-sm" type="submit"><?= Html::encode(Texte::t('bg_knopf')) ?></button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
