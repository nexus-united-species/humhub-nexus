<?php

/**
 * @var $a nexus\modules\marktplatz\models\Anzeige|null
 * @var $eingabe array|null   Formularwerte nach einem Fehler
 * @var $fehler string|null
 * @var $kategorien nexus\modules\marktplatz\models\Kategorie[]
 * @var $waehrungen nexus\modules\marktplatz\models\Waehrung[]
 * @var $ortsKreise humhub\modules\space\models\Space[]
 * @var $ortssuche bool
 */

use humhub\helpers\Html;
use nexus\modules\marktplatz\Module;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

$neu = $a === null;
$this->title = Texte::t($neu ? 'aufgeben' : 'bearbeiten') . ' – ' . Texte::t('titel');
$annahmeAlt = [];
if ($a !== null) {
    foreach ($a->preise as $p) {
        $annahmeAlt[(int)$p->waehrung_id] = (string)$p->preis;
    }
}
$w = function (string $feld, $vorgabe = '') use ($eingabe, $a) {
    if ($eingabe !== null) {
        return $eingabe[$feld] ?? '';
    }
    return $a !== null ? ($a->$feld ?? $vorgabe) : $vorgabe;
};
$angenommen = function (int $id) use ($eingabe, $annahmeAlt, $neu): bool {
    if ($eingabe !== null) {
        return !empty($eingabe['annahme'][$id]);
    }
    return $neu ? false : array_key_exists($id, $annahmeAlt);
};
$preis = fn(int $id) => $eingabe !== null ? (string)($eingabe['preis'][$id] ?? '') : ($annahmeAlt[$id] ?? '');
$art = (string)$w('art', 'biete');
$gewerblich = (bool)$w('gewerblich', 0);
$platzhalter = ['waehrung' => Texte::t('preis_platzhalter'), 'zeit' => Texte::t('preis_platzhalter_zeit'), 'tausch' => Texte::t('preis_platzhalter_tausch')];
?>
<div class="container nx-mk">
    <?= $this->render('_kopf', ['aktiv' => 'formular']) ?>
    <h2><?= Html::encode(Texte::t($neu ? 'aufgeben' : 'bearbeiten')) ?></h2>
    <?php if ($fehler) : ?>
        <div class="alert alert-danger" role="alert"><?= Html::encode($fehler) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="nx-mk-formular"
          action="<?= Html::encode(Url::to(array_merge(['/nexus-marktplatz/markt/speichern'], $neu ? [] : ['id' => $a->id]))) ?>">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <fieldset>
            <legend><?= Html::encode(Texte::t('f_was')) ?></legend>
            <div class="nx-mk-art-wahl nx-mk-art-gross" role="radiogroup">
                <label class="<?= $art === 'biete' ? 'nx-mk-gewaehlt' : '' ?>"><input type="radio" name="Anzeige[art]" value="biete" <?= $art === 'biete' ? 'checked' : '' ?>> 🎁 <?= Html::encode(Texte::t('f_biete')) ?></label>
                <label class="<?= $art === 'suche' ? 'nx-mk-gewaehlt' : '' ?>"><input type="radio" name="Anzeige[art]" value="suche" <?= $art === 'suche' ? 'checked' : '' ?>> 🔍 <?= Html::encode(Texte::t('f_suche')) ?></label>
            </div>
            <label for="nx-mk-kat"><?= Html::encode(Texte::t('kategorie')) ?></label>
            <select id="nx-mk-kat" name="Anzeige[kategorie_id]" class="form-control" required data-nx-mk-kategorie>
                <option value=""><?= Html::encode(Texte::t('bitte_waehlen')) ?></option>
                <?php foreach ($kategorien as $k) : ?>
                    <option value="<?= (int)$k->id ?>" data-lebensmittel="<?= (int)$k->hinweis_lebensmittel ?>" <?= (int)$w('kategorie_id') === (int)$k->id ? 'selected' : '' ?>><?= Html::encode($k->anzeige()) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="nx-mk-hinweis" data-nx-mk-lebensmittel-hinweis hidden>🥕 <?= Html::encode(Texte::t('hinweis_lebensmittel')) ?></p>

            <label for="nx-mk-titel"><?= Html::encode(Texte::t('f_titel')) ?></label>
            <input id="nx-mk-titel" type="text" name="Anzeige[titel]" class="form-control" required minlength="3" maxlength="120"
                   value="<?= Html::encode((string)$w('titel')) ?>" placeholder="<?= Html::encode(Texte::t('f_titel_beispiel')) ?>">

            <label for="nx-mk-text"><?= Html::encode(Texte::t('beschreibung')) ?></label>
            <textarea id="nx-mk-text" name="Anzeige[beschreibung]" class="form-control" rows="7" required maxlength="5000"
                      placeholder="<?= Html::encode(Texte::t('f_text_beispiel')) ?>"><?= Html::encode((string)$w('beschreibung')) ?></textarea>
        </fieldset>

        <fieldset>
            <legend><?= Html::encode(Texte::t('f_bilder')) ?></legend>
            <?php if ($a !== null && $a->bilder !== []) : ?>
                <div class="nx-mk-bilder-alt">
                    <?php foreach ($a->bilder as $b) : ?>
                        <label class="nx-mk-bild-alt">
                            <img src="<?= Html::encode($b->url(true)) ?>" alt="">
                            <span><input type="checkbox" name="Anzeige[bild_weg][]" value="<?= (int)$b->id ?>"> <?= Html::encode(Texte::t('f_bild_weg')) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <input type="file" name="bilder[]" accept="image/png,image/jpeg,image/gif,image/webp" multiple class="form-control" data-nx-mk-bilder
                   data-max="<?= Module::MAX_BILDER ?>" data-t-zu-viele="<?= Html::encode(sprintf(Texte::t('zu_viele_bilder'), Module::MAX_BILDER)) ?>">
            <p class="nx-mk-leise"><?= Html::encode(sprintf(Texte::t('f_bilder_hilfe'), Module::MAX_BILDER)) ?></p>
            <div class="nx-mk-bilder-vorschau" data-nx-mk-bilder-vorschau></div>
        </fieldset>

        <fieldset>
            <legend><?= Html::encode(Texte::t('f_annahme')) ?></legend>
            <p class="nx-mk-leise"><?= Html::encode(Texte::t('f_annahme_hilfe')) ?></p>
            <div class="nx-mk-waehrungen">
                <?php foreach ($waehrungen as $wa) : ?>
                    <?php $id = (int)$wa->id; $an = $angenommen($id); ?>
                    <div class="nx-mk-waehrung-zeile">
                        <label><input type="checkbox" name="Anzeige[annahme][<?= $id ?>]" value="1" <?= $an ? 'checked' : '' ?> data-nx-mk-annahme>
                            <?= Html::encode($wa->anzeige()) ?></label>
                        <?php if ($wa->mitPreis()) : ?>
                            <input type="text" name="Anzeige[preis][<?= $id ?>]" class="form-control" maxlength="60" value="<?= Html::encode($preis($id)) ?>"
                                   placeholder="<?= Html::encode($platzhalter[$wa->art] ?? '') ?>" aria-label="<?= Html::encode(Texte::t('preis') . ' ' . $wa->anzeigeName()) ?>" <?= $an ? '' : 'hidden' ?>>
                        <?php endif; ?>
                        <?php if ($wa->beschreibung !== '') : ?><span class="nx-mk-leise"><?= Html::encode($wa->beschreibung) ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset>
            <legend><?= Html::encode(Texte::t('wo')) ?></legend>
            <div class="nx-mk-ortsfilter" data-nx-mk-ort data-url="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/ortssuche'])) ?>"
                 data-t-keine="<?= Html::encode(Texte::t('ort_keine')) ?>" data-t-fehler="<?= Html::encode(Texte::t('ort_fehler')) ?>">
                <label for="nx-mk-ort"><?= Html::encode(Texte::t('f_ort')) ?></label>
                <div class="nx-mk-ort-zeile">
                    <input id="nx-mk-ort" type="text" name="Anzeige[ort]" class="form-control" maxlength="120" value="<?= Html::encode((string)$w('ort')) ?>"
                           placeholder="<?= Html::encode(Texte::t('f_ort_beispiel')) ?>" data-nx-mk-ort-feld autocomplete="off">
                    <?php if ($ortssuche) : ?>
                        <button type="button" class="btn btn-default" data-nx-mk-ort-suchen>📍 <?= Html::encode(Texte::t('f_ort_suchen')) ?></button>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="Anzeige[lat]" value="<?= Html::encode((string)$w('lat')) ?>" data-nx-mk-ort-lat>
                <input type="hidden" name="Anzeige[lng]" value="<?= Html::encode((string)$w('lng')) ?>" data-nx-mk-ort-lng>
                <ul class="nx-mk-ort-treffer" data-nx-mk-ort-liste hidden></ul>
                <p class="nx-mk-leise" data-nx-mk-ort-status><?= Html::encode(Texte::t($ortssuche ? 'f_ort_hilfe' : 'f_ort_hilfe_ohne')) ?></p>
            </div>
            <label class="nx-mk-check"><input type="checkbox" name="Anzeige[online]" value="1" <?= $w('online', 0) ? 'checked' : '' ?>> 🌐 <?= Html::encode(Texte::t('f_online')) ?></label>
            <?php if ($ortsKreise !== []) : ?>
                <label for="nx-mk-kreis"><?= Html::encode(Texte::t('f_ortskreis')) ?></label>
                <select id="nx-mk-kreis" name="Anzeige[ortskreis_id]" class="form-control">
                    <option value=""><?= Html::encode(Texte::t('f_ortskreis_keiner')) ?></option>
                    <?php foreach ($ortsKreise as $k) : ?>
                        <option value="<?= (int)$k->id ?>" <?= (int)$w('ortskreis_id') === (int)$k->id ? 'selected' : '' ?>><?= Html::encode($k->name) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="nx-mk-leise"><?= Html::encode(Texte::t('f_ortskreis_hilfe')) ?></p>
            <?php endif; ?>
        </fieldset>

        <?php $web = (bool)$w('oeffentlich', 0); ?>
        <fieldset>
            <legend><?= Html::encode(Texte::t('f_sicht_titel')) ?></legend>
            <div class="nx-mk-sicht-wahl" role="radiogroup" aria-label="<?= Html::encode(Texte::t('f_sicht_titel')) ?>">
                <label class="<?= $web ? '' : 'nx-mk-gewaehlt' ?>">
                    <input type="radio" name="Anzeige[oeffentlich]" value="0" <?= $web ? '' : 'checked' ?>>
                    <strong><?= Html::encode(Texte::t('sicht_portal')) ?></strong>
                    <span><?= Html::encode(Texte::t('f_sicht_portal_hilfe')) ?></span>
                </label>
                <label class="<?= $web ? 'nx-mk-gewaehlt' : '' ?>">
                    <input type="radio" name="Anzeige[oeffentlich]" value="1" <?= $web ? 'checked' : '' ?>>
                    <strong><?= Html::encode(Texte::t('sicht_web')) ?></strong>
                    <span><?= Html::encode(Texte::t('f_sicht_web_hilfe')) ?></span>
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend><?= Html::encode(Texte::t('f_mehr')) ?></legend>
            <label for="nx-mk-laufzeit"><?= Html::encode(Texte::t('f_laufzeit')) ?></label>
            <select id="nx-mk-laufzeit" name="Anzeige[laufzeit]" class="form-control nx-mk-schmal" <?= $neu ? '' : 'disabled data-nx-mk-laufzeit-neu' ?>>
                <?php foreach ([7, 14, 30, 60, 90] as $tage) : ?>
                    <option value="<?= $tage ?>" <?= $tage === Module::LAUFZEIT_TAGE ? 'selected' : '' ?>><?= Html::encode(sprintf(Texte::t('tage_n'), $tage)) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$neu) : ?>
                <label class="nx-mk-check"><input type="checkbox" data-nx-mk-laufzeit-schalter> <?= Html::encode(sprintf(Texte::t('f_laufzeit_neu'), Texte::datum($a->bis))) ?></label>
            <?php endif; ?>

            <label class="nx-mk-check"><input type="checkbox" name="Anzeige[gewerblich]" value="1" <?= $gewerblich ? 'checked' : '' ?> data-nx-mk-gewerblich> 🏪 <?= Html::encode(Texte::t('f_gewerblich')) ?></label>
            <div class="nx-mk-gewerblich-felder" data-nx-mk-gewerblich-felder <?= $gewerblich ? '' : 'hidden' ?>>
                <p class="nx-mk-leise"><?= Html::encode(Texte::t('f_gewerblich_hilfe')) ?></p>
                <label for="nx-mk-an-name"><?= Html::encode(Texte::t('f_anbieter_name')) ?></label>
                <input id="nx-mk-an-name" type="text" name="Anzeige[anbieter_name]" class="form-control" maxlength="160" value="<?= Html::encode((string)$w('anbieter_name')) ?>">
                <label for="nx-mk-an-anschrift"><?= Html::encode(Texte::t('f_anbieter_anschrift')) ?></label>
                <textarea id="nx-mk-an-anschrift" name="Anzeige[anbieter_anschrift]" class="form-control" rows="2" maxlength="300"><?= Html::encode((string)$w('anbieter_anschrift')) ?></textarea>
                <label for="nx-mk-an-email"><?= Html::encode(Texte::t('f_anbieter_email')) ?></label>
                <input id="nx-mk-an-email" type="email" name="Anzeige[anbieter_email]" class="form-control" maxlength="160" value="<?= Html::encode((string)$w('anbieter_email')) ?>">
            </div>

        </fieldset>

        <p class="nx-mk-hinweis">🤝 <?= Html::encode(Texte::t('hinweis_bezahlen')) ?></p>
        <div class="nx-mk-knoepfe">
            <button type="submit" class="btn btn-primary" data-nx-mk-senden data-t-laeuft="<?= Html::encode(Texte::t('f_wird_gespeichert')) ?>"><?= Html::encode(Texte::t($neu ? 'f_aufgeben' : 'speichern')) ?></button>
            <a class="btn btn-default" href="<?= Html::encode($neu ? Url::to(['/nexus-marktplatz/markt/index']) : $a->getUrl()) ?>"><?= Html::encode(Texte::t('abbrechen')) ?></a>
        </div>
    </form>
</div>
