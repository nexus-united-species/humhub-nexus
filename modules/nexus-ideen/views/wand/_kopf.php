<?php

use humhub\helpers\Html;
use nexus\modules\ideen\controllers\WandController;

/* @var humhub\modules\space\models\Space $kreis */
/* @var string $titel */
/* @var string|null $zurueck */

$flash = Yii::$app->session->getFlash(WandController::FLASH);
?>
<?php if (!empty($zurueck)) : ?>
    <p class="nx-id-zurueck"><?= Html::a('← ' . Html::encode($zurueck), $kreis->createUrl('/nexus-ideen/wand/index')) ?></p>
<?php endif; ?>
<?php if (is_array($flash)) : ?>
    <div class="nx-id-meldung<?= !empty($flash['fehler']) ? ' nx-id-meldung-fehler' : '' ?>" role="status"><?= Html::encode($flash['text'] ?? '') ?></div>
<?php endif; ?>
