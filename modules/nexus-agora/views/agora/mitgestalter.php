<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\services\Buergen;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;

/* Mitgestalter-Liste des Kreises mit persoenlichen Bestaetigungen (Uebergabe Abschnitt 8) */
/* @var $kreis Space */
/* @var $ich User */
/* @var $personen User[] */
/* @var $anzahlen array<int,int> */
/* @var $meine array */
/* @var $pflicht int */
/* @var $anlegenGesperrt string|null */
/* @var $darfEinstellungen bool */
/* @var $darfExport bool */

usort($personen, fn($x, $y) => strnatcasecmp($x->displayName, $y->displayName));
$meine = array_map('intval', $meine);
$knoepfe = '';
if ($anlegenGesperrt === null) {
    $knoepfe .= Html::a('＋ ' . Html::encode(Texte::t('neuer_antrag')), $kreis->createUrl('/nexus-agora/agora/formular'), ['class' => 'btn btn-primary']);
}
if ($darfEinstellungen) {
    $knoepfe .= Html::a('⚙ ' . Html::encode(Texte::t('einstellungen')), $kreis->createUrl('/nexus-agora/agora/einstellungen'), ['class' => 'btn btn-light']);
}
if (!empty($darfExport)) {
    $knoepfe .= Html::a('⬇ ' . Html::encode(Texte::t('export')), $kreis->createUrl('/nexus-agora/agora/export'), ['class' => 'btn btn-light', 'data-pjax-prevent' => '1', 'title' => Texte::t('hilfe_export')]);
}
$zurueck = $kreis->createUrl('/nexus-agora/agora/index', ['reiter' => 'mitgestalter']);
?>
<div class="panel panel-default nx-agora">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'titel' => Texte::t('agora'), 'knoepfe' => $knoepfe, 'mitHinweis' => false]) ?>
        <?= $this->render('_reiter', ['kreis' => $kreis, 'reiter' => 'mitgestalter']) ?>
        <p class="nx-ag-hinweis"><?= Html::encode($pflicht > 0 ? Texte::t('bg_pflicht_an', ['{n}' => $pflicht]) : Texte::t('bg_pflicht_aus')) ?>
            <?= Html::encode(Texte::t('bg_liste_hilfe')) ?> <?= Hilfe::info('buergschaft') ?></p>
        <table class="nx-ag-wer">
            <tbody>
            <?php foreach ($personen as $p) : ?>
                <?php $n = $anzahlen[(int)$p->id] ?? 0; ?>
                <tr>
                    <td><?= Html::a(Html::encode($p->displayName), $p->getUrl()) ?><br>
                        <span class="nx-ag-klein<?= $pflicht > 0 && $n < $pflicht ? ' nx-ag-fehlt' : '' ?>"><?= Html::encode($n === 0 ? Texte::t('bg_noch_keine') : Buergen::anzeige($n)) ?></span></td>
                    <td style="text-align:right">
                        <?php if ((int)$p->id !== (int)$ich->id) : ?>
                            <?php if (in_array((int)$p->id, $meine, true)) : ?>
                                <?= Html::beginForm(['/nexus-agora/buergschaft/zurueckziehen'], 'post', ['data-agora-frage' => Texte::t('bg_f_zurueck')]) ?>
                                    <?= Html::hiddenInput('person', $p->id) ?><?= Html::hiddenInput('zurueck', $zurueck) ?>
                                    <button class="btn btn-light btn-sm" type="submit">✓ <?= Html::encode(Texte::t('bg_zurueckziehen')) ?></button>
                                <?= Html::endForm() ?>
                            <?php else : ?>
                                <?= Html::beginForm(['/nexus-agora/buergschaft/bestaetigen'], 'post', ['data-agora-frage' => Texte::t('bg_dialog')]) ?>
                                    <?= Html::hiddenInput('person', $p->id) ?><?= Html::hiddenInput('zurueck', $zurueck) ?>
                                    <button class="btn btn-light btn-sm" type="submit"><?= Html::encode(Texte::t('bg_knopf')) ?></button>
                                <?= Html::endForm() ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
