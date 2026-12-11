<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\models\Uebertragung;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;

/* Bereich "Liquid Democracy" (Uebergabe Abschnitt 7 und 12) -- nur fuer eingefrorene Stimmberechtigte. */
/* @var $kreis Space */
/* @var $a Antrag */
/* @var $ich User */
/* @var $meine Stimme|null */
/* @var $meineUebertragung Uebertragung|null */
/* @var $anMich Uebertragung[] */
/* @var $berechtigt int[] */

if ($a->votingMode === Antrag::CANDIDATE_CHOICE) {
    return;
}
$nameVon = function (int $id): string {
    $u = User::findOne(['id' => $id]);
    return $u !== null ? $u->displayName : '#' . $id;
};
?>
<div class="nx-ag-ld">
    <h3><?= Html::encode(Texte::t('ld_titel')) ?> <?= Hilfe::info('uebertragen') ?></h3>
    <?php if ((int)$a->requiredVouches > 0) : ?>
        <p class="nx-ag-klein"><?= Html::encode(Texte::t('ld_buergschaft')) ?></p>
    <?php elseif ($meine !== null) : ?>
        <p class="nx-ag-klein"><?= Html::encode(Texte::t('ld_schon_direkt')) ?></p>
    <?php elseif ($meineUebertragung !== null) : ?>
        <p><strong><?= Html::encode(Texte::t('ld_aktiv', ['{name}' => $nameVon((int)$meineUebertragung->delegateId)])) ?></strong></p>
        <?= Html::beginForm($kreis->createUrl('/nexus-agora/agora/widerrufen', ['id' => $a->id]), 'post', ['data-agora-frage' => Texte::t('ld_f_widerrufen')]) ?>
            <button class="btn btn-light btn-sm" type="submit"><?= Html::encode(Texte::t('ld_widerrufen')) ?></button>
        <?= Html::endForm() ?>
        <p class="nx-ag-klein" style="margin-top:.5rem"><?= Html::encode(Texte::t('ld_vorrang')) ?></p>
    <?php else : ?>
        <?php
        $auswahl = [];
        foreach (User::find()->where(['id' => array_values(array_diff($berechtigt, [(int)$ich->id]))])->all() as $u) {
            $auswahl[(int)$u->id] = $u->displayName;
        }
        asort($auswahl, SORT_NATURAL | SORT_FLAG_CASE);
        ?>
        <?php if ($auswahl !== []) : ?>
            <?= Html::beginForm($kreis->createUrl('/nexus-agora/agora/uebertragen', ['id' => $a->id]), 'post', ['data-agora-frage' => Texte::t('ld_f_delegieren'), 'class' => 'nx-ag-ld-form']) ?>
                <label class="form-label" for="ag-ld-an"><?= Html::encode(Texte::t('ld_delegieren')) ?></label>
                <div class="nx-ag-knoepfe" style="margin-top:0">
                    <select id="ag-ld-an" name="an" class="form-select form-control" required style="max-width:22rem">
                        <option value=""><?= Html::encode(Texte::t('ld_waehlen')) ?></option>
                        <?php foreach ($auswahl as $id => $n) : ?><option value="<?= $id ?>"><?= Html::encode($n) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-light" type="submit"><?= Html::encode(Texte::t('ld_knopf')) ?></button>
                </div>
            <?= Html::endForm() ?>
            <p class="nx-ag-klein" style="margin-top:.5rem"><?= Html::encode(Texte::t('ld_hilfe')) ?></p>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($anMich !== [] && (int)$a->requiredVouches === 0) : ?>
        <p style="margin-top:.6rem"><strong><?= Html::encode(count($anMich) === 1 ? Texte::t('ld_eingehend_eins') : Texte::t('ld_eingehend', ['{n}' => count($anMich)])) ?></strong> <?= Hilfe::info('eingehend') ?>
            (<?= Html::encode(implode(', ', array_map(fn($u) => $nameVon((int)$u->delegatorId), $anMich))) ?>)</p>
        <p class="nx-ag-klein"><?= Html::encode(Texte::t('ld_empfaenger_hinweis')) ?></p>
    <?php endif; ?>
</div>
