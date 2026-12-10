<?php

/**
 * Reiter oben auf "Mitgestalten" und "Meine Aufgaben".
 *
 * @var $aktiv string mitgestalten | meine
 * @var $meineAnzahl int
 */

use humhub\helpers\Html;
use nexus\modules\projekte\services\Texte;
use yii\helpers\Url;
?>
<nav class="nx-mg-reiter" aria-label="<?= Html::encode(Texte::t('mg_menue')) ?>">
    <a class="<?= $aktiv === 'mitgestalten' ? 'aktiv' : '' ?>" href="<?= Html::encode(Url::to(['/nexus-projekte/mitgestalten/index'])) ?>">🙋 <?= Html::encode(Texte::t('mg_reiter_hilfe')) ?></a>
    <a class="<?= $aktiv === 'meine' ? 'aktiv' : '' ?>" href="<?= Html::encode(Url::to(['/nexus-projekte/meine/index'])) ?>">✅ <?= Html::encode(Texte::t('meine_aufgaben')) ?><?= $meineAnzahl > 0 ? ' (' . (int)$meineAnzahl . ')' : '' ?></a>
</nav>
