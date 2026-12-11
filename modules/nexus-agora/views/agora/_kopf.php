<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use nexus\modules\agora\controllers\AgoraController;
use nexus\modules\agora\Module;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;

/* @var $kreis Space */
/* @var $titel string */
/* @var $knoepfe string|null */

$meldung = Yii::$app->session->getFlash(AgoraController::FLASH);
$fuerAlleId = Module::instanz()?->kreisFuerAlle;
$fuerAlle = $fuerAlleId ? Space::findOne(['id' => $fuerAlleId]) : null;
?>
<div class="nx-ag-kopf">
    <div>
        <h1>🏛️ <?= Html::encode($titel) ?> <?= Hilfe::info($hilfe ?? 'agora') ?></h1>
        <p class="nx-ag-unter"><?= Html::encode(Texte::t('untertitel')) ?></p>
    </div>
    <?php if (!empty($knoepfe)) : ?><div class="nx-ag-knoepfe"><?= $knoepfe ?></div><?php endif; ?>
</div>
<?php if (is_array($meldung) && ($meldung['text'] ?? '') !== '') : ?>
    <div class="nx-ag-meldung<?= !empty($meldung['fehler']) ? ' fehler' : '' ?>" role="status"><?= Html::encode($meldung['text']) ?></div>
<?php endif; ?>
<?php if (!empty($mitHinweis)) : ?>
    <div class="nx-ag-hinweis">
        <?php if ($fuerAlle !== null) : ?>
            <p><?= strtr(Html::encode(Texte::t('hinweis_kreisuebergreifend')), ['{kreis}' => Html::a(Html::encode($fuerAlle->name), $fuerAlle->createUrl('/nexus-agora/agora/index'))]) ?></p>
        <?php endif; ?>
        <p><?= Html::encode(Texte::t('hinweis_projekte')) ?></p>
    </div>
<?php endif; ?>
