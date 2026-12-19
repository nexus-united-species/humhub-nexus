<?php

/**
 * "Mitgestalten – Hier brauchen wir dich": offene Aufgaben, Filter nach Archetyp, Koordination gesucht, Teams.
 *
 * @var $ich humhub\modules\user\models\User
 * @var $aufgaben array<int, array{aufgabe: nexus\modules\projekte\models\TeamAufgabe, team: nexus\modules\projekte\models\Team, meine: nexus\modules\projekte\models\TeamMitglied|null}>
 * @var $ohneKoordination nexus\modules\projekte\models\Team[]
 * @var $teams nexus\modules\projekte\models\Team[]
 * @var $meineAnzahl int
 * @var $ausschreibbar humhub\modules\space\models\Space[]
 * @var $leitbar nexus\modules\projekte\models\Team[] Teams, die der Mensch leitet (Knopf "Aufgabe hinzufuegen")
 */

use humhub\helpers\Html;
use nexus\modules\projekte\services\Archetypen;
use nexus\modules\projekte\services\Mitgestalten;
use nexus\modules\projekte\services\Texte;
use nexus\modules\projekte\services\Uebersetzen;
?>
<div class="container">
<div class="panel panel-default nx-pj nx-mg">
    <div class="panel-body">
        <?= $this->render('@nexus-projekte/views/mitgestalten/_reiter', ['aktiv' => 'mitgestalten', 'meineAnzahl' => $meineAnzahl]) ?>

        <h1 class="nx-mg-titel"><?= Html::encode(Texte::t('mg_titel')) ?></h1>
        <p class="nx-mg-einleitung"><?= Html::encode(Texte::t('mg_einleitung')) ?></p>

        <?php if ($ausschreibbar !== [] || $leitbar !== []) : ?>
            <div class="nx-mg-neu">
                <?php if ($leitbar !== []) : ?>
                    <span>✏️ <?= Html::encode(Texte::t('mg_team_neu_hilfe')) ?></span>
                    <form class="nx-mg-neu-zeile" method="get" data-nx-mg-neu>
                        <label for="nx-mg-neu-aufgabe"><?= Html::encode(Texte::t('mg_aufgabe_neu_fuer')) ?></label>
                        <select id="nx-mg-neu-aufgabe" class="form-control form-control-sm" data-nx-mg-neu-kreis>
                            <?php foreach ($leitbar as $t) : ?>
                                <option value="<?= Html::encode($t->url('formular', ['neueAufgabe' => 1]) . '#nx-neue-aufgabe') ?>"><?= Html::encode(Uebersetzen::team($t, 'titel') . ' – ' . ($t->kreis->name ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> <?= Html::encode(Texte::t('mg_aufgabe_neu')) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($ausschreibbar !== []) : ?>
                    <form class="nx-mg-neu-zeile" method="get" data-nx-mg-neu>
                        <label for="nx-mg-neu-kreis"><?= Html::encode(Texte::t('mg_team_neu')) ?> <?= Html::encode(Texte::t('mg_team_neu_in')) ?></label>
                        <select id="nx-mg-neu-kreis" class="form-control form-control-sm" data-nx-mg-neu-kreis>
                            <?php foreach ($ausschreibbar as $kreis) : ?>
                                <option value="<?= Html::encode($kreis->createUrl('/nexus-projekte/team/formular')) ?>"><?= Html::encode($kreis->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-light btn-sm"><i class="fa fa-plus"></i> <?= Html::encode(Texte::t('mg_team_neu')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <section class="nx-mg-gaben" aria-labelledby="nx-mg-gaben-titel">
            <h2 id="nx-mg-gaben-titel" class="nx-pj-abschnitt"><?= Html::encode(Texte::t('mg_gabe_frage')) ?></h2>
            <p class="nx-pj-leise"><?= Html::encode(Texte::t('mg_gabe_hilfe')) ?></p>
            <div class="nx-mg-filter" role="group" aria-label="<?= Html::encode(Texte::t('mg_gabe_frage')) ?>">
                <button type="button" class="nx-mg-gabe aktiv" data-nx-mg-typ="" aria-pressed="true"><?= Html::encode(Texte::t('mg_alle')) ?></button>
                <?php foreach (array_keys(Archetypen::ALLE) as $typ) : ?>
                    <button type="button" class="nx-mg-gabe" data-nx-mg-typ="<?= $typ ?>" aria-pressed="false" data-nx-mg-satz="<?= Html::encode(Archetypen::satz($typ)) ?>">
                        <span aria-hidden="true"><?= Archetypen::symbol($typ) ?></span> <?= Html::encode(Archetypen::name($typ)) ?></button>
                <?php endforeach; ?>
            </div>
            <p class="nx-mg-satz" data-nx-mg-satzfeld aria-live="polite"></p>
        </section>

        <h2 class="nx-pj-abschnitt"><?= Html::encode(sprintf(Texte::t('mg_offen_n'), count($aufgaben))) ?></h2>
        <?php if ($aufgaben === []) : ?>
            <p><?= Html::encode(Texte::t('mg_keine_offen')) ?></p>
        <?php else : ?>
            <div class="nx-mg-raster" data-nx-mg-liste>
                <?php foreach ($aufgaben as $e) : ?>
                    <?= $this->render('@nexus-projekte/views/mitgestalten/_karte', $e + ['ich' => $ich]) ?>
                <?php endforeach; ?>
            </div>
            <p class="nx-pj-hinweis" data-nx-mg-leer hidden><?= Html::encode(Texte::t('mg_filter_leer')) ?></p>
        <?php endif; ?>

        <?php if ($ohneKoordination !== []) : ?>
            <h2 class="nx-pj-abschnitt">🧭 <?= Html::encode(Texte::t('mg_verantwortung')) ?></h2>
            <p class="nx-pj-leise"><?= Html::encode(Texte::t('mg_koordination_was')) ?></p>
            <div class="nx-mg-raster">
                <?php foreach ($ohneKoordination as $team) : ?>
                    <?php $meine = $team->mitgliedschaft((int)$ich->id); $kontakt = Mitgestalten::ansprechpartner($team); ?>
                    <article class="nx-mg-karte nx-mg-koord" data-nx-mg-typen="brueckenbauer,architekt">
                        <h3><?= Html::encode(sprintf(Texte::t('mg_koordination_fuer'), Uebersetzen::team($team, 'titel'))) ?></h3>
                        <p><?= Html::encode(Texte::t('mg_koordination_satz')) ?></p>
                        <span class="nx-mg-chips"><span class="nx-mg-chip">⏱ <?= Html::encode(Texte::t('mg_koordination_zeit')) ?></span>
                            <span class="nx-mg-chip nx-mg-typ"><?= Html::encode(Archetypen::etikett('brueckenbauer')) ?></span>
                            <span class="nx-mg-chip nx-mg-typ"><?= Html::encode(Archetypen::etikett('architekt')) ?></span></span>
                        <div class="nx-mg-fuss">
                            <span class="nx-pj-leise">
                                <?php if ($kontakt !== null) : ?><?= Html::encode(Texte::t('mg_ansprechpartner')) ?>: <?= Html::encode($kontakt->displayName) ?><br><?php endif; ?>
                                <?= Html::encode($team->kreis->name) ?></span>
                            <?php if ($meine !== null && in_array($meine->status, ['angefragt', 'dabei'], true)) : ?>
                                <a class="nx-mg-marke" href="<?= Html::encode($team->url()) ?>"><?= Html::encode(Texte::t($meine->status === 'dabei' ? 'mg_im_team' : 'mg_angefragt')) ?></a>
                            <?php else : ?>
                                <a class="btn btn-primary btn-sm" href="<?= Html::encode($team->url('ansicht', ['koordination' => 1]) . '#mitmachen') ?>">🧭 <?= Html::encode(Texte::t('mg_ich_koordiniere_kurz')) ?></a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($teams !== []) : ?>
            <h2 class="nx-pj-abschnitt"><i class="fa fa-users"></i> <?= Html::encode(Texte::t('mg_teams')) ?></h2>
            <div class="nx-pj-raster">
                <?php foreach ($teams as $team) : ?>
                    <?= $this->render('@nexus-projekte/views/team/_kachel', ['team' => $team, 'kreisZeigen' => true]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="nx-pj-leise"><?= Html::encode(Texte::t('mg_eigene_idee')) ?></p>
    </div>
</div>
</div>
