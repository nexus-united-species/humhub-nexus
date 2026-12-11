<?php

/**
 * @var $a nexus\modules\marktplatz\models\Anzeige
 * @var $ich humhub\modules\user\models\User
 * @var $eigene bool
 * @var $darfBearbeiten bool
 * @var $darfLoeschen bool
 * @var $istModerator bool
 * @var $gemerkt bool
 * @var $vertrauen int|null
 * @var $uebersetzen bool
 * @var $ortskreis humhub\modules\space\models\Space|null
 * @var $meldung array|null
 */

use humhub\helpers\Html;
use humhub\modules\comment\widgets\Comments;
use humhub\modules\content\widgets\ContentObjectLinks;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\services\Darstellung;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

$this->title = $a->titel . ' – ' . Texte::t('titel');
$anbieter = $a->anbieter;
$bilder = $a->bilder;
$post = fn(string $aktion) => Url::to(['/nexus-marktplatz/markt/' . $aktion, 'id' => $a->id]);
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="container nx-mk">
    <?= $this->render('_kopf', ['aktiv' => 'alle', 'istModerator' => $istModerator]) ?>
    <?= Darstellung::meldung($meldung) ?>
    <p><a href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/index'])) ?>">← <?= Html::encode(Texte::t('zur_uebersicht')) ?></a></p>

    <?php if ($a->ausgeblendet) : ?>
        <div class="alert alert-warning">
            <strong><?= Html::encode(Texte::t('ausgeblendet_titel')) ?></strong>
            <?= Html::encode(Texte::t('grund')) ?>: <?= Html::encode((string)$a->ausgeblendet_grund) ?>
        </div>
    <?php elseif ($eigene && $a->abgelaufen()) : ?>
        <div class="alert alert-info"><?= Html::encode(Texte::t('abgelaufen_hinweis')) ?></div>
    <?php endif; ?>

    <div class="nx-mk-anzeige" data-nx-mk-tr-bereich>
        <div class="nx-mk-galerie">
            <?php if ($bilder === []) : ?>
                <div class="nx-mk-galerie-gross nx-mk-ohne-bild" aria-hidden="true"><?= Html::encode($a->kategorie?->symbol ?: '🛒') ?></div>
            <?php else : ?>
                <a href="<?= Html::encode($bilder[0]->url()) ?>" target="_blank" rel="noopener" data-nx-mk-gross-link>
                    <img class="nx-mk-galerie-gross" src="<?= Html::encode($bilder[0]->url()) ?>" alt="<?= Html::encode($a->titel) ?>" data-nx-mk-gross>
                </a>
                <?php if (count($bilder) > 1) : ?>
                    <div class="nx-mk-galerie-leiste">
                        <?php foreach ($bilder as $i => $b) : ?>
                            <button type="button" class="nx-mk-daumen<?= $i === 0 ? ' nx-mk-gewaehlt' : '' ?>" data-nx-mk-daumen="<?= Html::encode($b->url()) ?>"
                                    aria-label="<?= Html::encode(sprintf(Texte::t('bild_n'), $i + 1)) ?>">
                                <img src="<?= Html::encode($b->url(true)) ?>" alt="" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="nx-mk-info">
            <div class="nx-mk-karte-marken nx-mk-statisch"><?= Darstellung::artMarke($a) ?><?= Darstellung::standMarke($a) ?></div>
            <span class="nx-mk-kategorie"><?= Html::encode($a->kategorie?->anzeige() ?? '') ?></span>
            <h2 data-nx-mk-tr="titel"><?= Html::encode($a->titel) ?></h2>

            <div class="nx-mk-annahme">
                <strong><?= Html::encode(Texte::t($a->art === Anzeige::BIETE ? 'annahme_biete' : 'annahme_suche')) ?></strong>
                <ul>
                    <?php foreach ($a->annahmen() as $e) : ?>
                        <?php $w = $e['waehrung']; $preis = $w->preisText($e['preis']); ?>
                        <li>
                            <span class="nx-mk-waehrung"><?= Html::encode($w->anzeige()) ?></span>
                            <?php if ($preis !== '') : ?><span class="nx-mk-preis"><?= Html::encode($preis) ?></span><?php endif; ?>
                            <?php if ($w->link !== '' || $w->beschreibung !== '') : ?>
                                <a class="nx-mk-was" href="<?= Html::encode($w->link ?: '#') ?>" <?= $w->link !== '' ? 'target="_blank" rel="noopener"' : '' ?>
                                   title="<?= Html::encode($w->beschreibung) ?>"><?= Html::encode(Texte::t('was_ist_das')) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <dl class="nx-mk-fakten">
                <?php if ($a->ort !== '' || $a->online) : ?>
                    <dt><?= Html::encode(Texte::t('wo')) ?></dt><dd><?= Html::encode(Darstellung::kurzOrt($a)) ?></dd>
                <?php endif; ?>
                <dt><?= Html::encode(Texte::t('laeuft_bis')) ?></dt><dd><?= Html::encode(Texte::datum($a->bis)) ?></dd>
                <dt><?= Html::encode(Texte::t('sichtbar')) ?></dt><dd><?= Darstellung::sichtMarke($a) ?></dd>
                <?php if ($ortskreis !== null) : ?>
                    <dt><?= Html::encode(Texte::t('auch_im_kreis')) ?></dt>
                    <dd><a href="<?= Html::encode($ortskreis->getUrl()) ?>"><?= Html::encode($ortskreis->name) ?></a></dd>
                <?php endif; ?>
            </dl>

            <?php if ($anbieter !== null) : ?>
                <div class="nx-mk-anbieter">
                    <a href="<?= Html::encode($anbieter->getUrl()) ?>"><img src="<?= Html::encode($anbieter->getProfileImage()->getUrl()) ?>" alt="" width="40" height="40" class="img-rounded"></a>
                    <div>
                        <a href="<?= Html::encode($anbieter->getUrl()) ?>"><strong><?= Html::encode($anbieter->displayName) ?></strong></a>
                        <?php if ($vertrauen !== null) : ?>
                            <div class="nx-mk-vertrauen" title="<?= Html::encode(Texte::t('vertrauen_hilfe')) ?>">
                                🫂 <?= Html::encode($vertrauen === 0 ? Texte::t('vertrauen_null') : sprintf(Texte::t($vertrauen === 1 ? 'vertrauen_eins' : 'vertrauen_n'), $vertrauen)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($a->gewerblich) : ?>
                <div class="nx-mk-gewerblich">
                    <strong>🏪 <?= Html::encode(Texte::t('gewerblich_angebot')) ?></strong>
                    <div><?= Html::encode($a->anbieter_name) ?></div>
                    <div><?= nl2br(Html::encode($a->anbieter_anschrift)) ?></div>
                    <div><a href="mailto:<?= Html::encode($a->anbieter_email) ?>"><?= Html::encode($a->anbieter_email) ?></a></div>
                </div>
            <?php endif; ?>

            <div class="nx-mk-knoepfe">
                <?php if (!$eigene && $anbieter !== null) : ?>
                    <a href="#" class="btn btn-primary" data-action-click="ui.modal.load"
                       data-action-url="<?= Html::encode(Url::to(['/mail/mail/create', 'userGuid' => $anbieter->guid, 'title' => mb_substr(Texte::t('nachricht_betreff') . ': ' . $a->titel, 0, 255)])) ?>">
                        ✉️ <?= Html::encode(Texte::t('nachricht_schreiben')) ?></a>
                <?php endif; ?>
                <form method="post" action="<?= Html::encode($post('merken')) ?>" class="nx-mk-inline" data-nx-mk-merken>
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-default" aria-pressed="<?= $gemerkt ? 'true' : 'false' ?>">
                        <span data-nx-mk-merk-stern><?= $gemerkt ? '★' : '☆' ?></span> <span data-nx-mk-merk-text><?= Html::encode(Texte::t($gemerkt ? 'gemerkt' : 'merken')) ?></span>
                    </button>
                </form>
                <?php if ($uebersetzen) : ?>
                    <button type="button" class="btn btn-default" data-nx-mk-tr-knopf data-url="<?= Html::encode($post('uebersetzen')) ?>"
                            data-t-an="<?= Html::encode(Texte::t('tr_knopf')) ?>" data-t-aus="<?= Html::encode(Texte::t('tr_original')) ?>"
                            data-t-laeuft="<?= Html::encode(Texte::t('tr_laeuft')) ?>" data-t-fehler="<?= Html::encode(Texte::t('tr_fehler')) ?>">
                        <i class="fa fa-language"></i> <span><?= Html::encode(Texte::t('tr_knopf')) ?></span></button>
                <?php endif; ?>
            </div>
            <p class="nx-mk-leise" data-nx-mk-tr-status role="status" aria-live="polite" hidden></p>
        </div>
    </div>

    <section class="nx-mk-beschreibung">
        <h3><?= Html::encode(Texte::t('beschreibung')) ?></h3>
        <div data-nx-mk-tr="beschreibung"><?= Yii::$app->formatter->asNtext($a->beschreibung) ?></div>
        <?php if ($a->kategorie?->hinweis_lebensmittel) : ?>
            <p class="nx-mk-hinweis">🥕 <?= Html::encode(Texte::t('hinweis_lebensmittel')) ?></p>
        <?php endif; ?>
        <p class="nx-mk-hinweis">🤝 <?= Html::encode(Texte::t('hinweis_bezahlen')) ?></p>
    </section>

    <?php if ($darfBearbeiten || $darfLoeschen) : ?>
        <section class="nx-mk-eigene-aktionen">
            <h3><?= Html::encode(Texte::t($eigene ? 'deine_anzeige' : 'moderation')) ?></h3>
            <div class="nx-mk-knoepfe">
                <?php if ($darfBearbeiten) : ?>
                    <a class="btn btn-default" href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/formular', 'id' => $a->id])) ?>">✏️ <?= Html::encode(Texte::t('bearbeiten')) ?></a>
                    <form method="post" action="<?= Html::encode($post('stand')) ?>" class="nx-mk-inline">
                        <?= $csrf ?>
                        <label class="sr-only" for="nx-mk-stand"><?= Html::encode(Texte::t('stand')) ?></label>
                        <select id="nx-mk-stand" name="stand" class="form-control nx-mk-schmal" data-nx-mk-sofort>
                            <?php foreach (Anzeige::STAENDE as $s) : ?>
                                <option value="<?= $s ?>" <?= $a->stand === $s ? 'selected' : '' ?>><?= Html::encode(Texte::t('stand_' . $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-default"><?= Html::encode(Texte::t('speichern')) ?></button></noscript>
                    </form>
                    <form method="post" action="<?= Html::encode($post('verlaengern')) ?>" class="nx-mk-inline">
                        <?= $csrf ?><input type="hidden" name="zurueck" value="anzeige">
                        <button type="submit" class="btn btn-default">⏳ <?= Html::encode(sprintf(Texte::t('verlaengern_um'), \nexus\modules\marktplatz\Module::LAUFZEIT_TAGE)) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($darfLoeschen) : ?>
                    <form method="post" action="<?= Html::encode($post('loeschen')) ?>" class="nx-mk-inline" data-nx-mk-frage="<?= Html::encode(Texte::t('loeschen_frage')) ?>">
                        <?= $csrf ?>
                        <button type="submit" class="btn btn-danger">🗑 <?= Html::encode(Texte::t('loeschen')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ($istModerator && !$eigene) : ?>
                <?php if ($a->ausgeblendet) : ?>
                    <form method="post" action="<?= Html::encode($post('einblenden')) ?>" class="nx-mk-inline">
                        <?= $csrf ?><button type="submit" class="btn btn-default">👁 <?= Html::encode(Texte::t('einblenden')) ?></button>
                    </form>
                <?php else : ?>
                    <details class="nx-mk-ausklapp">
                        <summary><?= Html::encode(Texte::t('ausblenden')) ?></summary>
                        <form method="post" action="<?= Html::encode($post('ausblenden')) ?>">
                            <?= $csrf ?>
                            <label for="nx-mk-aus-grund"><?= Html::encode(Texte::t('ausblenden_grund')) ?></label>
                            <textarea id="nx-mk-aus-grund" name="grund" class="form-control" rows="2" required minlength="5" maxlength="500"></textarea>
                            <button type="submit" class="btn btn-warning"><?= Html::encode(Texte::t('ausblenden')) ?></button>
                        </form>
                    </details>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (!$eigene) : ?>
        <details class="nx-mk-ausklapp nx-mk-melden">
            <summary>⚑ <?= Html::encode(Texte::t('melden')) ?></summary>
            <form method="post" action="<?= Html::encode($post('melden')) ?>">
                <?= $csrf ?>
                <label for="nx-mk-melden-grund"><?= Html::encode(Texte::t('melden_grund')) ?></label>
                <textarea id="nx-mk-melden-grund" name="grund" class="form-control" rows="2" required minlength="5" maxlength="500"></textarea>
                <button type="submit" class="btn btn-default"><?= Html::encode(Texte::t('melden_senden')) ?></button>
            </form>
        </details>
    <?php endif; ?>

    <section class="nx-mk-kommentare">
        <h3>💬 <?= Html::encode(Texte::t('kommentare')) ?></h3>
        <p class="nx-mk-leise"><?= Html::encode(Texte::t('kommentare_hilfe')) ?></p>
        <div data-content-key="<?= (int)$a->content->id ?>">
            <div class="wall-entry-controls social-controls">
                <?= ContentObjectLinks::widget(['object' => $a, 'seperator' => ' &middot; ']) ?>
            </div>
            <?= Comments::widget(['content' => $a->content, 'viewMode' => Comments::VIEW_MODE_FULL]) ?>
        </div>
    </section>
</div>
