<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use nexus\modules\agora\services\Texte;

/* @var $kreis Space */
/* @var $reiter string */
?>
<nav class="nx-ag-reiter" aria-label="<?= Html::encode(Texte::t('agora')) ?>">
    <?php foreach (['aktiv', 'abgeschlossen', 'meine', 'mitgestalter'] as $r) : ?>
        <?= Html::a(Html::encode(Texte::t('reiter_' . $r)), $kreis->createUrl('/nexus-agora/agora/index', ['reiter' => $r]), ['class' => $r === $reiter ? 'aktiv' : '', 'aria-current' => $r === $reiter ? 'page' : null]) ?>
    <?php endforeach; ?>
</nav>
