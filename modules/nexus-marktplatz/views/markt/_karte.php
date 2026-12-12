<?php

/**
 * Eine Anzeige als Karte in Liste, "Meine" und Merkliste
 * @var $a nexus\modules\marktplatz\models\Anzeige
 * @var $km float|null
 * @var $gemerkt bool
 */

use humhub\helpers\Html;
use nexus\modules\marktplatz\services\Darstellung;

$km = $km ?? null;
$gemerkt = $gemerkt ?? false;
?>
<article class="nx-mk-karte<?= $a->laeuft() ? '' : ' nx-mk-karte-blass' ?>">
    <a class="nx-mk-karte-link" href="<?= Html::encode($a->getUrl()) ?>">
        <?= Darstellung::vorschaubild($a, 'nx-mk-karte-bild') ?>
        <span class="nx-mk-karte-marken"><?= Darstellung::artMarke($a) ?><?= Darstellung::standMarke($a) ?><?= $a->oeffentlich ? Darstellung::sichtMarke($a, true) : '' ?></span>
        <?php if ($gemerkt) : ?><span class="nx-mk-merk-marke" aria-hidden="true">★</span><?php endif; ?>
    </a>
    <div class="nx-mk-karte-text">
        <span class="nx-mk-kategorie"><?= Html::encode($a->kategorie?->anzeige() ?? '') ?></span>
        <h3><a href="<?= Html::encode($a->getUrl()) ?>"><?= Html::encode($a->titel) ?></a></h3>
        <?php $wer = Darstellung::anbieterKurz($a); ?>
        <?php if ($wer !== '') : ?><p class="nx-mk-anbieter-kurz">👤 <?= Html::encode($wer) ?></p><?php endif; ?>
        <p class="nx-mk-annahme-kurz"><?= Html::encode(Darstellung::annahmeKurz($a)) ?></p>
        <p class="nx-mk-leise"><?= Html::encode(Darstellung::kurzOrt($a)) ?><?= $km !== null ? ' · ' . Html::encode(Darstellung::km($km)) : '' ?></p>
    </div>
</article>
