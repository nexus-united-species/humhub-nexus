<?php

/**
 * Kopf aller Marktplatz-Seiten: Titel, Reiter, "Anzeige aufgeben"
 * @var $aktiv string  alle|meine|verwaltung|formular
 * @var $istModerator bool
 */

use humhub\helpers\Html;
use nexus\modules\marktplatz\assets\MarktAsset;
use nexus\modules\marktplatz\services\Rechte;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

MarktAsset::register($this);
$istModerator = $istModerator ?? Rechte::istModerator(Yii::$app->user->getIdentity());
$reiter = [
    'alle' => [Texte::t('reiter_alle'), ['/nexus-marktplatz/markt/index']],
    'meine' => [Texte::t('reiter_meine'), ['/nexus-marktplatz/markt/meine']],
];
if ($istModerator) {
    $reiter['verwaltung'] = [Texte::t('reiter_verwaltung'), ['/nexus-marktplatz/verwaltung/index']];
}
?>
<div class="nx-mk-kopf">
    <div class="nx-mk-kopf-zeile">
        <h1>🛒 <?= Html::encode(Texte::t('titel')) ?></h1>
        <?php if ($aktiv !== 'formular') : ?>
            <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/formular'])) ?>">＋ <?= Html::encode(Texte::t('aufgeben')) ?></a>
        <?php endif; ?>
    </div>
    <p class="nx-mk-unterzeile"><?= Html::encode(Texte::t('unterzeile')) ?></p>
    <nav class="nx-mk-reiter" aria-label="<?= Html::encode(Texte::t('titel')) ?>">
        <?php foreach ($reiter as $schluessel => [$text, $url]) : ?>
            <a href="<?= Html::encode(Url::to($url)) ?>" class="<?= $schluessel === $aktiv ? 'nx-mk-reiter-aktiv' : '' ?>"<?= $schluessel === $aktiv ? ' aria-current="page"' : '' ?>><?= Html::encode($text) ?></a>
        <?php endforeach; ?>
    </nav>
</div>
