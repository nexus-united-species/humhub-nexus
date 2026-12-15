<?php

use humhub\helpers\Html;
use nexus\modules\ideen\services\Texte;

/* @var humhub\modules\space\models\Space $kreis */
/* @var nexus\modules\ideen\models\Gruppe[] $gruppen */
/* @var array<int, nexus\modules\ideen\models\Idee[]> $jeGruppe */
/* @var array<int, array{k: int, g: int}> $zahlen */
/* @var bool $leitung */

$gesamt = array_sum(array_map('count', $jeGruppe));
?>
<div class="panel panel-default nx-id">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'zurueck' => null]) ?>
        <div class="nx-id-wandkopf">
            <div>
                <h1 class="nx-id-h1">💡 <?= Html::encode(Texte::t('ideenwand')) ?></h1>
                <p class="nx-id-untertitel"><?= Html::encode(Texte::t('untertitel')) ?></p>
            </div>
            <div class="nx-id-knoepfe">
                <?= Html::a('＋ ' . Html::encode(Texte::t('aufhaengen')), $kreis->createUrl('/nexus-ideen/wand/formular'), ['class' => 'btn btn-primary']) ?>
                <?php if ($leitung) : ?>
                    <?= Html::a('⚙ ' . Html::encode(Texte::t('gruppen_ordnen')), $kreis->createUrl('/nexus-ideen/wand/gruppen'), ['class' => 'btn btn-light']) ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($gesamt === 0) : ?>
            <div class="nx-id-leer">
                <p class="nx-id-leer-gross">📌</p>
                <p><?= Html::encode(Texte::t('leer')) ?></p>
            </div>
        <?php endif; ?>

        <?php foreach ($gruppen as $g) : ?>
            <?php $liste = $jeGruppe[(int)$g->id] ?? []; ?>
            <?php if ($liste === [] && $gesamt === 0) { continue; } ?>
            <details class="nx-id-gruppe" <?= $g->eingeklappt ? '' : 'open' ?>>
                <summary class="nx-id-gruppe-kopf">
                    <span class="nx-id-gruppe-name"><?= Html::encode($g->anzeige()) ?></span>
                    <span class="nx-id-gruppe-zahl"><?= count($liste) ?></span>
                </summary>
                <?php if ($liste === []) : ?>
                    <p class="nx-id-gruppe-leer"><?= Html::encode(Texte::t('gruppe_leer')) ?></p>
                <?php else : ?>
                    <div class="nx-id-raster">
                        <?php foreach ($liste as $idee) : ?>
                            <?= $this->render('_zettel', ['idee' => $idee, 'z' => $zahlen[(int)$idee->id] ?? ['k' => 0, 'g' => 0]]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </details>
        <?php endforeach; ?>
    </div>
</div>
