<?php

/**
 * @var $auswahl array<int, array{aufgabe: nexus\modules\projekte\models\TeamAufgabe, team: nexus\modules\projekte\models\Team}>
 * @var $gesamt int
 */

use humhub\helpers\Html;
use nexus\modules\projekte\services\Archetypen;
use nexus\modules\projekte\services\Texte;
use nexus\modules\projekte\services\Uebersetzen;
use yii\helpers\Url;
?>
<div class="panel panel-default nx-pj nx-mg-kasten">
    <div class="panel-heading">🙋 <strong><?= Html::encode(Texte::t('mg_kasten_titel')) ?></strong></div>
    <div class="panel-body" style="padding-top:0">
        <ul class="nx-mg-kurzliste">
            <?php foreach ($auswahl as $e) : ?>
                <?php $a = $e['aufgabe']; ?>
                <li>
                    <a href="<?= Html::encode($e['team']->url('ansicht', ['aufgabe' => $a->id]) . '#mitmachen') ?>"><strong><?= Html::encode(Uebersetzen::aufgabe($a, 'titel')) ?></strong></a>
                    <span class="nx-pj-leise">
                        <?php foreach ($a->archetypenListe() as $typ) : ?><span title="<?= Html::encode(Archetypen::name($typ)) ?>"><?= Archetypen::symbol($typ) ?></span> <?php endforeach; ?>
                        <?= $a->aufwand ? '⏱ ' . Html::encode(Uebersetzen::aufgabe($a, 'aufwand')) . ' · ' : '' ?><?= Html::encode(Uebersetzen::team($e['team'], 'titel')) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <a href="<?= Html::encode(Url::to(['/nexus-projekte/mitgestalten/index'])) ?>"><?= Html::encode(sprintf(Texte::t('mg_kasten_alle'), $gesamt)) ?> →</a>
    </div>
</div>
