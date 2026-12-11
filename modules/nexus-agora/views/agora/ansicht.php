<?php

use humhub\helpers\Html;
use humhub\modules\comment\widgets\Comments;
use humhub\modules\content\widgets\ContentObjectLinks;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Bearbeitung;
use nexus\modules\agora\models\Beschluss;
use nexus\modules\agora\models\Historie;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\services\Regeln;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;
use nexus\modules\agora\services\Zeit;

/* @var $kreis Space */
/* @var $a Antrag */
/* @var $ich User */
/* @var $reiter string */
/* @var $istMitglied bool */
/* @var $stimmen Stimme[] */
/* @var $meine Stimme|null */
/* @var $personen User[] */
/* @var $bearbeitungen Bearbeitung[] */
/* @var $historie Historie[] */
/* @var $beschluss Beschluss|null */
/* @var $optionen \nexus\modules\agora\models\Option[] */
/* @var $stichwahl Antrag|null */
/* @var $ursprung Antrag|null */
/* @var $meineUebertragung \nexus\modules\agora\models\Uebertragung|null */
/* @var $anMich \nexus\modules\agora\models\Uebertragung[] */

$optLabel = [];
foreach ($optionen as $o) { $optLabel[(int)$o->id] = $o->label; }
$istAuswahl = $a->votingMode === Antrag::SINGLE_CHOICE;
$wahlText = fn(?string $c, $opt = null) => $opt !== null && isset($optLabel[(int)$opt]) ? $optLabel[(int)$opt]
    : match ($c) { 'YES' => Texte::t('ja'), 'NO' => Texte::t('nein'), 'ABSTAIN' => Texte::t('enthaltung'), default => '–' };
$name = fn(int $id, ?string $ersatz = null) => isset($personen[$id]) ? $personen[$id]->displayName : ($ersatz ?? '#' . $id);
$schritt = function (string $s, string $text, string $frage, string $klasse = 'btn-light') use ($kreis, $a) {
    return Html::beginForm($kreis->createUrl('/nexus-agora/agora/schritt', ['id' => $a->id, 'schritt' => $s]), 'post', ['data-agora-frage' => $frage])
        . Html::submitButton(Html::encode($text), ['class' => 'btn ' . $klasse]) . Html::endForm();
};
$berechtigt = $a->stimmberechtigte();
$anzahlBerechtigt = $berechtigt === null ? 0 : count($berechtigt);
$gueltigAbgestimmt = $berechtigt === null ? 0 : count(array_filter($stimmen, fn($s) => in_array((int)$s->voterId, $berechtigt, true)));
$beteiligungText = function (int $n, int $m, float $p): string {
    if ($n === 0) {
        return Texte::t('keine_stimmen');
    }
    $werte = ['{p}' => (string)round($p * 100), '{n}' => $n, '{m}' => $m];
    return Texte::t($m === 1 ? 'beteiligung_eine_person' : ($n === 1 ? 'beteiligung_eins' : 'beteiligung'), $werte);
};
$meldung = Yii::$app->session->getFlash(\nexus\modules\agora\controllers\AgoraController::FLASH);
$anzahlEdits = count($bearbeitungen);
?>
<div class="panel panel-default nx-agora">
    <div class="panel-body">
        <p><?= Html::a('← ' . Html::encode(Texte::t('zurueck')), $kreis->createUrl('/nexus-agora/agora/index')) ?></p>
        <?php if (is_array($meldung) && ($meldung['text'] ?? '') !== '') : ?>
            <div class="nx-ag-meldung<?= !empty($meldung['fehler']) ? ' fehler' : '' ?>" role="status"><?= Html::encode($meldung['text']) ?></div>
        <?php endif; ?>

        <?= $this->render('_status', ['status' => $a->status]) ?> <?= Hilfe::info('status') ?>
        <h1 style="font-size:1.45rem;margin:.4rem 0"><?= Html::encode($a->title) ?></h1>
        <div class="nx-ag-meta">
            <span><?= Html::encode(Texte::t('von', ['{name}' => $a->creatorName])) ?></span>
            <?php if ($a->kategorieAnzeige() !== '') : ?><span><?= Html::encode($a->kategorieAnzeige()) ?></span><?php endif; ?>
            <span><?= Html::encode(Texte::t('version', ['{v}' => (int)$a->version])) ?></span>
            <?php if ($anzahlEdits > 0) : ?>
                <span><?= Html::a(Html::encode($anzahlEdits === 1 ? Texte::t('edit_eine') : Texte::t('edits_anzeigen', ['{n}' => $anzahlEdits])), '#nx-ag-edits') ?></span>
            <?php endif; ?>
        </div>

        <nav class="nx-ag-reiter">
            <?php foreach (['details', 'diskussion', 'historie'] as $r) : ?>
                <?php if ($r === 'diskussion' && (!$istMitglied || $a->status === Antrag::DRAFT)) { continue; } ?>
                <?= Html::a(Html::encode(Texte::t($r)) . ($r === 'diskussion' ? ' (' . (int)\humhub\modules\comment\models\Comment::find()->where(['content_id' => $a->content->id])->count() . ')' : ''),
                    $kreis->createUrl('/nexus-agora/agora/ansicht', ['id' => $a->id, 'reiter' => $r]), ['class' => $r === $reiter ? 'aktiv' : '']) ?>
            <?php endforeach; ?>
        </nav>

        <?php if ($reiter === 'details') : ?>
            <?php if ($a->status === Antrag::DRAFT) : ?><p class="nx-ag-warnung"><?= Html::encode(Texte::t('entwurf_nur_du')) ?></p><?php endif; ?>
            <?php if ($a->status === Antrag::WITHDRAWN) : ?><p class="nx-ag-warnung"><?= Html::encode(Texte::t('zurueckgezogen_hinweis')) ?></p><?php endif; ?>
            <?php if (!$istMitglied) : ?><p class="nx-ag-warnung"><?= Html::encode(Texte::t('nicht_mitglied_sicht')) ?></p><?php endif; ?>

            <div class="nx-ag-text"><?= Html::encode($a->description) ?></div>
            <?php if ($ursprung !== null) : ?>
                <p class="nx-ag-hinweis"><?= strtr(Html::encode(Texte::t('ursprung_link')), ['{titel}' => Html::a(Html::encode($ursprung->title), $ursprung->getUrl())]) ?></p>
            <?php endif; ?>
            <?php if ($istAuswahl && $optionen !== []) : ?>
                <div class="nx-ag-kasten">
                    <h2><?= Html::encode(Texte::t('optionen')) ?></h2>
                    <ol class="nx-ag-optionen-anzeige"><?php foreach ($optionen as $o) : ?><li><?= Html::encode($o->label) ?></li><?php endforeach; ?></ol>
                </div>
            <?php endif; ?>

            <?php if ($a->status === Antrag::VOTING) : ?>
                <div class="nx-ag-kasten">
                    <h2><?= Html::encode(Texte::t('abstimmen')) ?> <?= Hilfe::info('transparent') ?></h2>
                    <?php if (Regeln::darfAbstimmen($a, $ich) && (int)$a->requiredVouches > 0) : ?>
                        <?php $hab = count(array_diff(array_unique(array_intersect(\nexus\modules\agora\services\Buergen::buergenVon((int)$ich->id), $berechtigt ?? [])), [(int)$ich->id])); ?>
                        <?php if ($hab < (int)$a->requiredVouches) : ?>
                            <div class="nx-ag-warnung"><strong><?= Html::encode(Texte::t('bg_noch_nicht')) ?></strong> –
                                <?= Html::encode(Texte::t('bg_noch_nicht_text', ['{n}' => (int)$a->requiredVouches, '{m}' => $hab])) ?>
                                <?= Html::a(Html::encode(Texte::t('bg_zur_liste')), $kreis->createUrl('/nexus-agora/agora/index', ['reiter' => 'mitgestalter'])) ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (Regeln::darfAbstimmen($a, $ich)) : ?>
                        <?php if ($meine !== null) : ?><p class="nx-ag-klein"><?= Html::encode(Texte::t('schon_abgestimmt')) ?> <?= Html::encode(Texte::t('deine_stimme', ['{wahl}' => $wahlText($meine->choice, $meine->selectedOptionId)])) ?></p><?php endif; ?>
                        <?= Html::beginForm($kreis->createUrl('/nexus-agora/agora/stimme', ['id' => $a->id]), 'post') ?>
                            <div class="nx-ag-wahl" role="radiogroup">
                                <?php
                                $auswahl = $istAuswahl
                                    ? array_merge(array_map(fn($o) => ['wert' => 'O' . $o->id, 'text' => $o->label, 'an' => $meine !== null && (int)$meine->selectedOptionId === (int)$o->id && $meine->choice !== 'ABSTAIN'], $optionen),
                                        [['wert' => 'ABSTAIN', 'text' => Texte::t('enthaltung'), 'an' => $meine !== null && $meine->choice === 'ABSTAIN']])
                                    : array_map(fn($w, $s) => ['wert' => $w, 'text' => Texte::t($s), 'an' => $meine !== null && $meine->choice === $w], ['YES', 'NO', 'ABSTAIN'], ['ja', 'nein', 'enthaltung']);
                                ?>
                                <?php foreach ($auswahl as $w) : ?>
                                    <input type="radio" name="wahl" id="ag-w-<?= Html::encode($w['wert']) ?>" value="<?= Html::encode($w['wert']) ?>" required<?= $w['an'] ? ' checked' : '' ?>>
                                    <label for="ag-w-<?= Html::encode($w['wert']) ?>"><?= Html::encode($w['text']) ?></label>
                                <?php endforeach; ?>
                            </div>
                            <label class="form-label" for="ag-begr"><?= Html::encode(Texte::t('begruendung')) ?></label> <?= Hilfe::info('begruendung') ?>
                            <textarea id="ag-begr" class="form-control" name="begruendung" rows="3" maxlength="5000" placeholder="<?= Html::encode(Texte::t('begruendung_platzhalter')) ?>"><?= Html::encode($meine?->reasoning ?? '') ?></textarea>
                            <div class="nx-ag-knoepfe"><button class="btn btn-primary" type="submit"><?= Html::encode(Texte::t($meine === null ? 'stimme_abgeben' : 'stimme_aktualisieren')) ?></button></div>
                        <?= Html::endForm() ?>
                    <?php elseif ($istMitglied) : ?>
                        <p class="nx-ag-warnung"><?= Html::encode(Texte::t('spaeter_beigetreten')) ?></p>
                    <?php endif; ?>
                    <?php if (Regeln::darfAbstimmen($a, $ich)) : ?>
                        <?= $this->render('_uebertragung', ['kreis' => $kreis, 'a' => $a, 'ich' => $ich, 'meine' => $meine,
                            'meineUebertragung' => $meineUebertragung, 'anMich' => $anMich, 'berechtigt' => $berechtigt ?? [], 'personen' => $personen]) ?>
                    <?php endif; ?>
                    <p class="nx-ag-klein" style="margin-top:.6rem"><?= Html::encode(Texte::t('zaehler', ['{n}' => $gueltigAbgestimmt, '{m}' => $anzahlBerechtigt])) ?> <?= Hilfe::info('quorum') ?></p>
                </div>
            <?php endif; ?>

            <?php if ($istMitglied && $a->status !== Antrag::DRAFT) : ?>
                <?php $nKomm = (int)\humhub\modules\comment\models\Comment::find()->where(['content_id' => $a->content->id])->count(); ?>
                <p><?= Html::a('💬 ' . Html::encode($nKomm === 1 ? Texte::t('zur_diskussion_eins') : Texte::t('zur_diskussion', ['{n}' => $nKomm])),
                    $kreis->createUrl('/nexus-agora/agora/ansicht', ['id' => $a->id, 'reiter' => 'diskussion']), ['class' => 'btn btn-light']) ?></p>
            <?php endif; ?>

            <div class="nx-ag-kasten">
                <h2><?= Html::encode(Texte::t('zeitplan')) ?></h2>
                <dl class="nx-ag-zeitplan">
                    <dt><?= Html::encode(Texte::t('z_erstellt')) ?></dt><dd><?= Html::encode(Zeit::anzeige($a->createdAt)) ?></dd>
                    <?php foreach (['discussionStartedAt' => 'z_diskussion', 'votingStartedAt' => 'z_gestartet', 'votingEndsAt' => 'z_endet', 'decidedAt' => 'z_entschieden', 'archivedAt' => 'z_archiviert', 'withdrawnAt' => 'z_zurueckgezogen'] as $feld => $schluessel) : ?>
                        <?php if ($a->$feld !== null) : ?><dt><?= Html::encode(Texte::t($schluessel)) ?></dt><dd><?= Html::encode(Zeit::anzeige($a->$feld)) ?></dd><?php endif; ?>
                    <?php endforeach; ?>
                </dl>
                <?php if ($a->status === Antrag::VOTING) : ?>
                    <p style="margin:.6rem 0 0">🗳️ <?= Html::encode(Texte::t('endet_in', ['{rest}' => Zeit::rest($a->votingEndsAt)])) ?></p>
                <?php endif; ?>
                <?php
                $knoepfe = '';
                if (Regeln::darfEntwurfAendern($a, $ich)) {
                    $knoepfe .= $schritt('diskussion', Texte::t('k_diskussion'), Texte::t('f_diskussion'), 'btn-primary');
                    $knoepfe .= Html::a(Html::encode(Texte::t('k_bearbeiten')), $kreis->createUrl('/nexus-agora/agora/formular', ['id' => $a->id]), ['class' => 'btn btn-light']);
                    $knoepfe .= $schritt('loeschen', Texte::t('k_loeschen'), Texte::t('f_loeschen'), 'btn-danger');
                }
                if (Regeln::darfInDiskussionBearbeiten($a, $ich)) {
                    $knoepfe .= Html::a(Html::encode(Texte::t('k_bearbeiten')), $kreis->createUrl('/nexus-agora/agora/formular', ['id' => $a->id]), ['class' => 'btn btn-light']);
                }
                $startSperre = null;
                if (Regeln::darfStarten($a, $ich)) {
                    $startSperre = Regeln::startenGesperrt($a);
                    if ($startSperre === null) {
                        $knoepfe .= $schritt('starten', Texte::t('k_starten'), Texte::t('f_starten'), 'btn-primary');
                    }
                }
                if (Regeln::darfZurueckziehen($a, $ich)) {
                    $knoepfe .= $schritt('zurueckziehen', Texte::t('k_zurueckziehen'), Texte::t('f_zurueckziehen'));
                }
                if (Regeln::darfArchivieren($a, $ich)) {
                    $knoepfe .= $schritt('archivieren', Texte::t('k_archivieren'), Texte::t('f_archivieren'));
                }
                ?>
                <?php if ($startSperre !== null) : ?><p class="nx-ag-klein" style="margin-top:.6rem"><?= Html::encode($startSperre) ?></p><?php endif; ?>
                <?php if ($knoepfe !== '') : ?><div class="nx-ag-knoepfe"><?= $knoepfe ?><?= Regeln::darfZurueckziehen($a, $ich) ? Hilfe::info('zurueckziehen') : '' ?></div><?php endif; ?>
            </div>

            <?php if ($beschluss !== null) : ?>
                <?php $gez = (int)$beschluss->yesVotes + (int)$beschluss->noVotes + (int)$beschluss->abstainVotes; ?>
                <div class="nx-ag-kasten">
                    <h2><?= Html::encode(Texte::t('ergebnis')) ?> <?= Hilfe::info($beschluss->resultReason === 'TIE_REQUIRES_RUNOFF' ? 'stichwahl' : 'quorum') ?></h2>
                    <p class="nx-ag-ergebnis <?= Html::encode($beschluss->result) ?>"><?= Html::encode(Texte::t('e_' . $beschluss->result)) ?></p>
                    <?php if ($beschluss->resultReason !== null) : ?>
                        <p><?= Html::encode(Texte::t('r_' . $beschluss->resultReason)) ?></p>
                    <?php elseif ($beschluss->result === 'rejected' && (int)$beschluss->yesVotes === (int)$beschluss->noVotes) : ?>
                        <p><?= Html::encode(Texte::t('r_rejected_gleich')) ?></p>
                    <?php endif; ?>
                    <?php $jeOption = $beschluss->optionResults !== null ? json_decode($beschluss->optionResults, true) : null; ?>
                    <?php if (is_array($jeOption)) : ?>
                        <?php $hoechst = $jeOption === [] ? 0 : max($jeOption); ?>
                        <?php if ($beschluss->result === 'approved') : ?>
                            <?php foreach ($jeOption as $oid => $n) { if ($n === $hoechst) { echo '<p><strong>' . Html::encode(Texte::t('gewinner', ['{option}' => $optLabel[(int)$oid] ?? '#' . $oid])) . '</strong></p>'; } } ?>
                        <?php endif; ?>
                        <ul class="nx-ag-optionen-anzeige">
                            <?php foreach ($optionen as $o) : ?>
                                <?php $n = (int)($jeOption[$o->id] ?? $jeOption[(string)$o->id] ?? 0); ?>
                                <li><?= Html::encode($o->label) ?>: <?= Html::encode($n === 1 ? Texte::t('stimmen_option_eins') : Texte::t('stimmen_option', ['{n}' => $n])) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <p><?= Html::encode(Texte::t('enthaltungen', ['{n}' => (int)$beschluss->abstainVotes])) ?></p>
                    <?php else : ?>
                        <p><?= Html::encode(Texte::t('stimmen_je', ['{ja}' => (int)$beschluss->yesVotes, '{nein}' => (int)$beschluss->noVotes, '{enth}' => (int)$beschluss->abstainVotes])) ?></p>
                    <?php endif; ?>
                    <?php if ($stichwahl !== null) : ?>
                        <p><?= Html::a('➜ ' . Html::encode(Texte::t('stichwahl_link', ['{titel}' => $stichwahl->title])), $stichwahl->getUrl(), ['class' => 'btn btn-primary']) ?></p>
                    <?php endif; ?>
                    <p><?= Html::encode($beteiligungText($gez, (int)$beschluss->eligibleVotersCount, (float)$beschluss->participation)) ?></p>
                    <p class="nx-ag-klein"><?= Html::encode(Texte::t('beschluss_hash', ['{kurz}' => substr($beschluss->hash, 0, 12)])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($istMitglied && in_array($a->status, [Antrag::VOTING, Antrag::VOTING_ENDED, Antrag::DECIDED, Antrag::ARCHIVED], true)) : ?>
                <div class="nx-ag-kasten">
                    <h2><?= Html::encode(Texte::t('wer_wie')) ?></h2>
                    <?php
                    if ($beschluss !== null) {
                        $zeilen = array_map(fn($g) => ['id' => (int)$g['voterId'], 'wahl' => $g['choice'], 'opt' => $g['selectedOptionId'] ?? null, 'begr' => null, 'via' => $g['delegatedVia'] ?? null], $beschluss->gezaehlt());
                        $begr = [];
                        foreach ($stimmen as $s) { $begr[(int)$s->voterId] = $s->reasoning; }
                        foreach ($zeilen as &$z) { $z['begr'] = $z['via'] === null ? ($begr[$z['id']] ?? null) : null; }
                        unset($z);
                    } else {
                        $zeilen = [];
                        foreach ($stimmen as $s) {
                            if ($berechtigt !== null && in_array((int)$s->voterId, $berechtigt, true)) {
                                $zeilen[] = ['id' => (int)$s->voterId, 'wahl' => $s->choice, 'opt' => $s->selectedOptionId, 'begr' => $s->reasoning, 'via' => null];
                            }
                        }
                    }
                    ?>
                    <?php if ($zeilen === []) : ?>
                        <p class="nx-ag-klein"><?= Html::encode(Texte::t('noch_niemand')) ?></p>
                    <?php else : ?>
                        <table class="nx-ag-wer">
                            <tbody>
                            <?php foreach ($zeilen as $z) : ?>
                                <tr>
                                    <td><?= Html::encode($name($z['id'])) ?></td>
                                    <td><strong><?= Html::encode($wahlText($z['wahl'], $z['wahl'] === 'ABSTAIN' ? null : $z['opt'])) ?></strong></td>
                                    <td><?= $z['via'] !== null ? '<em>' . Html::encode(Texte::t('ld_uebertragen_von', ['{name}' => $name((int)$z['via'])])) . '</em>' : Html::encode((string)$z['begr']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($anzahlEdits > 0) : ?>
                <div class="nx-ag-kasten" id="nx-ag-edits">
                    <h2><?= Html::encode(Texte::t('edit_verlauf')) ?> <?= Hilfe::info('bearbeiten') ?></h2>
                    <?php foreach ($bearbeitungen as $b) : ?>
                        <div class="nx-ag-edit">
                            <p class="nx-ag-klein"><?= Html::encode(Zeit::anzeige($b->editedAt)) ?> · <?= Html::encode(Texte::t('h_PROPOSAL_EDITED', ['{vb}' => $b->versionBefore, '{va}' => $b->versionAfter])) ?><?= $b->editReason !== null ? ' · ' . Html::encode(Texte::t('edit_grund', ['{grund}' => $b->editReason])) : '' ?></p>
                            <details>
                                <summary><?= Html::encode(Texte::t('edit_vorher')) ?></summary>
                                <p><strong><?= Html::encode($b->oldTitle) ?></strong></p>
                                <div class="nx-ag-text"><?= Html::encode($b->oldDescription) ?></div>
                            </details>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php elseif ($reiter === 'diskussion') : ?>
            <div class="nx-ag-diskussion" data-content-key="<?= (int)$a->content->id ?>">
                <div class="wall-entry-controls social-controls">
                    <?= ContentObjectLinks::widget(['object' => $a, 'seperator' => ' &middot; ']) ?>
                </div>
                <?= Comments::widget(['content' => $a->content, 'viewMode' => Comments::VIEW_MODE_FULL]) ?>
            </div>
        <?php else : ?>
            <p class="nx-ag-hinweis"><?= Html::encode(Texte::t('historie_hinweis')) ?> <?= Hilfe::info('historie') ?></p>
            <ul class="nx-ag-historie">
                <?php foreach ($historie as $h) : ?>
                    <?php
                    $d = $h->daten();
                    $text = match ($h->eventType) {
                        'PROPOSAL_EDITED' => Texte::t('h_PROPOSAL_EDITED', ['{vb}' => $d['versionBefore'] ?? '?', '{va}' => $d['versionAfter'] ?? '?']),
                        'PROPOSAL_STATUS_CHANGED' => Texte::t('h_PROPOSAL_STATUS_CHANGED', ['{von}' => Texte::status((string)($d['from'] ?? '')), '{nach}' => Texte::status((string)($d['to'] ?? ''))]),
                        'RESULT_CALCULATED' => Texte::t('h_RESULT_CALCULATED', ['{ergebnis}' => Texte::t('e_' . ($d['result'] ?? 'invalid'))]),
                        'DELEGATION_CREATED', 'DELEGATION_REVOKED', 'DELEGATION_REVOKED_BY_DIRECT_VOTE', 'DELEGATION_SUPERSEDED', 'DELEGATION_EXPIRED', 'DELEGATION_INVALIDATED'
                            => Texte::t('h_' . $h->eventType, ['{von}' => (string)($d['delegatorName'] ?? '?'), '{an}' => (string)($d['delegateName'] ?? '?')]),
                        default => Texte::t('h_' . $h->eventType) === 'h_' . $h->eventType ? $h->eventType : Texte::t('h_' . $h->eventType),
                    };
                    if ($istMitglied && $h->eventType === 'VOTE_CAST') {
                        $text .= ': ' . $wahlText($d['choice'] ?? null, ($d['choice'] ?? '') === 'ABSTAIN' ? null : ($d['selectedOptionId'] ?? null));
                    } elseif ($istMitglied && $h->eventType === 'VOTE_CHANGED') {
                        $text .= ': ' . $wahlText($d['old']['choice'] ?? null, ($d['old']['choice'] ?? '') === 'ABSTAIN' ? null : ($d['old']['selectedOptionId'] ?? null))
                            . ' → ' . $wahlText($d['new']['choice'] ?? null, ($d['new']['choice'] ?? '') === 'ABSTAIN' ? null : ($d['new']['selectedOptionId'] ?? null));
                    }
                    ?>
                    <li><time><?= Html::encode(Zeit::anzeige($h->timestamp)) ?></time><strong><?= Html::encode((string)$h->actorName) ?></strong> · <?= Html::encode($text) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
