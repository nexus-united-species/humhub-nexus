<?php

/** @var $anzeigen nexus\modules\marktplatz\models\Anzeige[] */

use humhub\helpers\Html;
use nexus\modules\marktplatz\services\Darstellung;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;
?>
<div class="panel panel-default nx-mk nx-mk-kachel">
    <div class="panel-heading">🛒 <strong><?= Html::encode(Texte::t('kachel_titel')) ?></strong></div>
    <div class="panel-body">
        <?php if ($anzeigen === []) : ?>
            <p class="nx-mk-leise"><?= Html::encode(Texte::t('kachel_leer')) ?></p>
        <?php else : ?>
            <div class="nx-mk-rotation" data-nx-mk-rotation aria-live="polite">
                <?php foreach ($anzeigen as $i => $a) : ?>
                    <a class="nx-mk-folie<?= $i === 0 ? ' nx-mk-aktiv' : '' ?>" href="<?= Html::encode($a->getUrl()) ?>"<?= $i === 0 ? '' : ' hidden' ?>>
                        <?= Darstellung::vorschaubild($a, 'nx-mk-folie-bild') ?>
                        <span class="nx-mk-folie-text">
                            <?= Darstellung::artMarke($a) ?>
                            <strong><?= Html::encode($a->titel) ?></strong>
                            <span class="nx-mk-leise"><?= Html::encode(Darstellung::kurzOrt($a)) ?></span>
                            <span class="nx-mk-annahme-kurz"><?= Html::encode(Darstellung::annahmeKurz($a)) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (count($anzeigen) > 1) : ?>
                <div class="nx-mk-punkte" aria-hidden="true">
                    <?php foreach ($anzeigen as $i => $a) : ?><span class="<?= $i === 0 ? 'nx-mk-aktiv' : '' ?>"></span><?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="nx-mk-kachel-fuss">
            <a href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/index'])) ?>"><?= Html::encode(Texte::t('kachel_alle')) ?> →</a>
            <a class="btn btn-sm btn-primary" href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/formular'])) ?>">＋ <?= Html::encode(Texte::t('aufgeben')) ?></a>
        </div>
    </div>
</div>
