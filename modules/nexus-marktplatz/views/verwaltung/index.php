<?php

/**
 * @var $meldungen nexus\modules\marktplatz\models\Meldung[]
 * @var $ausgeblendet nexus\modules\marktplatz\models\Anzeige[]
 * @var $waehrungen nexus\modules\marktplatz\models\Waehrung[]
 * @var $kategorien nexus\modules\marktplatz\models\Kategorie[]
 * @var $istAdmin bool
 * @var $meldung array|null
 */

use humhub\helpers\Html;
use humhub\modules\user\models\User;
use nexus\modules\marktplatz\models\Waehrung;
use nexus\modules\marktplatz\services\Darstellung;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

$this->title = Texte::t('reiter_verwaltung') . ' – ' . Texte::t('titel');
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
$artNamen = ['waehrung' => Texte::t('art_waehrung'), 'tausch' => Texte::t('art_tausch'), 'zeit' => Texte::t('art_zeit'), 'geschenk' => Texte::t('art_geschenk')];

$waehrungFormular = function (?Waehrung $w) use ($csrf, $artNamen) {
    $id = $w?->id;
    ob_start(); ?>
    <form method="post" action="<?= Html::encode(Url::to(array_merge(['/nexus-marktplatz/verwaltung/waehrung'], $id ? ['id' => $id] : []))) ?>" class="nx-mk-verw-formular">
        <?= $csrf ?>
        <label><?= Html::encode(Texte::t('v_symbol')) ?><input type="text" name="Waehrung[symbol]" class="form-control" maxlength="16" value="<?= Html::encode($w?->symbol ?? '') ?>" placeholder="💶"></label>
        <label><?= Html::encode(Texte::t('v_name')) ?><input type="text" name="Waehrung[name]" class="form-control" maxlength="60" required value="<?= Html::encode($w?->anzeigeName() ?? '') ?>" placeholder="Bitcoin"></label>
        <label><?= Html::encode(Texte::t('v_zeichen')) ?><input type="text" name="Waehrung[zeichen]" class="form-control" maxlength="12" value="<?= Html::encode($w?->zeichen ?? '') ?>" placeholder="BTC"></label>
        <label><?= Html::encode(Texte::t('v_art')) ?>
            <select name="Waehrung[art]" class="form-control">
                <?php foreach ($artNamen as $wert => $text) : ?>
                    <option value="<?= $wert ?>" <?= ($w?->art ?? 'waehrung') === $wert ? 'selected' : '' ?>><?= Html::encode($text) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label class="nx-mk-verw-breit"><?= Html::encode(Texte::t('v_beschreibung')) ?><input type="text" name="Waehrung[beschreibung]" class="form-control" maxlength="500" value="<?= Html::encode($w?->beschreibung ?? '') ?>"></label>
        <label class="nx-mk-verw-breit"><?= Html::encode(Texte::t('v_link')) ?><input type="url" name="Waehrung[link]" class="form-control" maxlength="255" value="<?= Html::encode($w?->link ?? '') ?>" placeholder="https://"></label>
        <?php if ($w !== null) : ?>
            <label><?= Html::encode(Texte::t('v_sortierung')) ?><input type="number" name="Waehrung[sortierung]" class="form-control" value="<?= (int)$w->sortierung ?>"></label>
        <?php endif; ?>
        <label class="nx-mk-check"><input type="checkbox" name="Waehrung[aktiv]" value="1" <?= ($w?->aktiv ?? 1) ? 'checked' : '' ?>> <?= Html::encode(Texte::t('v_aktiv')) ?></label>
        <button type="submit" class="btn btn-primary btn-sm"><?= Html::encode(Texte::t($w ? 'speichern' : 'v_anlegen')) ?></button>
    </form>
    <?php return ob_get_clean();
};
?>
<div class="container nx-mk">
    <?= $this->render('@nexus-marktplatz/views/markt/_kopf', ['aktiv' => 'verwaltung', 'istModerator' => true]) ?>
    <?= Darstellung::meldung($meldung) ?>

    <section id="meldungen">
        <h2>⚑ <?= Html::encode(Texte::t('v_meldungen')) ?></h2>
        <?php if ($meldungen === []) : ?>
            <p class="nx-mk-leise"><?= Html::encode(Texte::t('v_keine_meldungen')) ?></p>
        <?php else : ?>
            <ul class="nx-mk-verw-liste">
                <?php foreach ($meldungen as $m) : ?>
                    <?php $melder = User::findOne(['id' => $m->user_id]); ?>
                    <li>
                        <a href="<?= Html::encode($m->anzeige?->getUrl() ?? '#') ?>"><strong><?= Html::encode($m->anzeige?->titel ?? '–') ?></strong></a>
                        <span class="nx-mk-leise"><?= Html::encode(Texte::zeit($m->erstellt_am)) ?> · <?= Html::encode($melder?->displayName ?? '–') ?></span>
                        <div>„<?= Html::encode($m->grund) ?>“</div>
                        <form method="post" action="<?= Html::encode(Url::to(['/nexus-marktplatz/verwaltung/meldung-erledigt', 'id' => $m->id])) ?>" class="nx-mk-inline">
                            <?= $csrf ?><button type="submit" class="btn btn-sm btn-default">✓ <?= Html::encode(Texte::t('v_erledigt')) ?></button>
                        </form>
                        <span class="nx-mk-leise"><?= Html::encode(Texte::t('v_meldung_hilfe')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section>
        <h2>👁 <?= Html::encode(Texte::t('v_ausgeblendet')) ?></h2>
        <?php if ($ausgeblendet === []) : ?>
            <p class="nx-mk-leise"><?= Html::encode(Texte::t('v_keine_ausgeblendet')) ?></p>
        <?php else : ?>
            <ul class="nx-mk-verw-liste">
                <?php foreach ($ausgeblendet as $a) : ?>
                    <li><a href="<?= Html::encode($a->getUrl()) ?>"><?= Html::encode($a->titel) ?></a> – <span class="nx-mk-leise"><?= Html::encode((string)$a->ausgeblendet_grund) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <?php if ($istAdmin) : ?>
        <section id="waehrungen">
            <h2>💱 <?= Html::encode(Texte::t('v_waehrungen')) ?></h2>
            <p class="nx-mk-leise"><?= Html::encode(Texte::t('v_waehrungen_hilfe')) ?></p>
            <?php foreach ($waehrungen as $w) : ?>
                <details class="nx-mk-verw-eintrag<?= $w->aktiv ? '' : ' nx-mk-karte-blass' ?>">
                    <summary><?= Html::encode($w->anzeige()) ?><?= $w->zeichen !== '' ? ' (' . Html::encode($w->zeichen) . ')' : '' ?> · <span class="nx-mk-leise"><?= Html::encode($artNamen[$w->art] ?? $w->art) ?><?= $w->aktiv ? '' : ' · ' . Html::encode(Texte::t('v_aus')) ?></span></summary>
                    <?= $waehrungFormular($w) ?>
                </details>
            <?php endforeach; ?>
            <h3><?= Html::encode(Texte::t('v_neue_waehrung')) ?></h3>
            <?= $waehrungFormular(null) ?>
        </section>

        <section id="kategorien">
            <h2>🗂 <?= Html::encode(Texte::t('v_kategorien')) ?></h2>
            <p class="nx-mk-leise"><?= Html::encode(Texte::t('v_kategorien_hilfe')) ?></p>
            <?php foreach (array_merge(array_values($kategorien), [null]) as $k) : ?>
                <?php if ($k === null) : ?><h3><?= Html::encode(Texte::t('v_neue_kategorie')) ?></h3><?php endif; ?>
                <form method="post" action="<?= Html::encode(Url::to(array_merge(['/nexus-marktplatz/verwaltung/kategorie'], $k ? ['id' => $k->id] : []))) ?>" class="nx-mk-verw-formular nx-mk-verw-zeile<?= $k && !$k->aktiv ? ' nx-mk-karte-blass' : '' ?>">
                    <?= $csrf ?>
                    <input type="text" name="Kategorie[symbol]" class="form-control nx-mk-symbol-feld" maxlength="16" value="<?= Html::encode($k?->symbol ?? '') ?>" aria-label="<?= Html::encode(Texte::t('v_symbol')) ?>" placeholder="📦">
                    <input type="text" name="Kategorie[name]" class="form-control" maxlength="80" required value="<?= Html::encode($k?->name() ?? '') ?>" aria-label="<?= Html::encode(Texte::t('v_name')) ?>">
                    <?php if ($k !== null) : ?>
                        <input type="number" name="Kategorie[sortierung]" class="form-control nx-mk-zahl-feld" value="<?= (int)$k->sortierung ?>" aria-label="<?= Html::encode(Texte::t('v_sortierung')) ?>">
                    <?php endif; ?>
                    <label class="nx-mk-check"><input type="checkbox" name="Kategorie[hinweis_lebensmittel]" value="1" <?= $k?->hinweis_lebensmittel ? 'checked' : '' ?>> 🥕 <?= Html::encode(Texte::t('v_lebensmittel')) ?></label>
                    <label class="nx-mk-check"><input type="checkbox" name="Kategorie[aktiv]" value="1" <?= ($k?->aktiv ?? 1) ? 'checked' : '' ?>> <?= Html::encode(Texte::t('v_aktiv')) ?></label>
                    <button type="submit" class="btn btn-sm <?= $k ? 'btn-default' : 'btn-primary' ?>"><?= Html::encode(Texte::t($k ? 'speichern' : 'v_anlegen')) ?></button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
