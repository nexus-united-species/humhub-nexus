<?php

/**
 * @var $filter array
 * @var $ansicht string liste|karte
 * @var $treffer array<int, array{anzeige: nexus\modules\marktplatz\models\Anzeige, km: float|null}>
 * @var $kategorien nexus\modules\marktplatz\models\Kategorie[]
 * @var $waehrungen nexus\modules\marktplatz\models\Waehrung[]
 * @var $kreis humhub\modules\space\models\Space|null
 * @var $gemerkt int[]
 * @var $istModerator bool
 * @var $eingestellt bool
 * @var $meldung array|null
 */

use humhub\helpers\Html;
use nexus\modules\marktplatz\assets\LeafletAsset;
use nexus\modules\marktplatz\services\Darstellung;
use nexus\modules\marktplatz\services\Suche;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

$this->title = Texte::t('titel');
$basis = array_filter($filter, fn($v) => $v !== '' && $v !== 0 && $v !== null);
unset($basis['km']);
if (!empty($filter['lat']) && $filter['km'] !== Suche::OHNE_GRENZE) {
    $basis['km'] = $filter['km'];
}
$umschalten = fn(string $ziel) => Url::to(array_merge(['/nexus-marktplatz/markt/index'], $basis, $ziel === 'karte' ? ['ansicht' => 'karte'] : []));
$karteMoeglich = Yii::$app->hasModule('nexus-karte');
if ($ansicht === 'karte' && $karteMoeglich) {
    LeafletAsset::register($this);
}
?>
<div class="container nx-mk">
    <?= $this->render('_kopf', ['aktiv' => 'alle', 'istModerator' => $istModerator]) ?>
    <?= Darstellung::meldung($meldung) ?>
    <?php if (!$eingestellt) : ?>
        <div class="alert alert-warning"><?= Html::encode(Texte::t('nicht_eingestellt')) ?></div>
    <?php endif; ?>

    <?php if ($kreis !== null) : ?>
        <div class="nx-mk-hinweis">
            <?= Html::encode(sprintf(Texte::t('aus_kreis'), $kreis->name)) ?>
            · <a href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/index'])) ?>"><?= Html::encode(Texte::t('alle_zeigen')) ?></a>
        </div>
    <?php endif; ?>

    <form class="nx-mk-filter" method="get" action="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/index'])) ?>">
        <?php if ($kreis !== null) : ?><input type="hidden" name="kreis" value="<?= (int)$kreis->id ?>"><?php endif; ?>
        <?php if ($ansicht === 'karte') : ?><input type="hidden" name="ansicht" value="karte"><?php endif; ?>
        <div class="nx-mk-art-wahl" role="radiogroup" aria-label="<?= Html::encode(Texte::t('art')) ?>">
            <?php foreach (['' => Texte::t('alle'), 'biete' => Texte::t('angebote'), 'suche' => Texte::t('gesuche')] as $wert => $text) : ?>
                <label class="<?= $filter['art'] === $wert ? 'nx-mk-gewaehlt' : '' ?>">
                    <input type="radio" name="art" value="<?= Html::encode($wert) ?>" <?= $filter['art'] === $wert ? 'checked' : '' ?> data-nx-mk-sofort> <?= Html::encode($text) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="nx-mk-filter-felder">
            <input type="search" name="q" class="form-control" value="<?= Html::encode($filter['q']) ?>" placeholder="<?= Html::encode(Texte::t('suchen_platzhalter')) ?>" aria-label="<?= Html::encode(Texte::t('suchen')) ?>">
            <select name="kategorie" class="form-control" aria-label="<?= Html::encode(Texte::t('kategorie')) ?>" data-nx-mk-sofort>
                <option value=""><?= Html::encode(Texte::t('alle_kategorien')) ?></option>
                <?php foreach ($kategorien as $k) : ?>
                    <option value="<?= (int)$k->id ?>" <?= $filter['kategorie'] === (int)$k->id ? 'selected' : '' ?>><?= Html::encode($k->anzeige()) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="waehrung" class="form-control" aria-label="<?= Html::encode(Texte::t('annahme')) ?>" data-nx-mk-sofort>
                <option value=""><?= Html::encode(Texte::t('alle_waehrungen')) ?></option>
                <?php foreach ($waehrungen as $w) : ?>
                    <option value="<?= (int)$w->id ?>" <?= $filter['waehrung'] === (int)$w->id ? 'selected' : '' ?>><?= Html::encode($w->anzeige()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="nx-mk-filter-felder nx-mk-ortsfilter" data-nx-mk-ort data-url="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/ortssuche'])) ?>"
             data-t-keine="<?= Html::encode(Texte::t('ort_keine')) ?>" data-t-fehler="<?= Html::encode(Texte::t('ort_fehler')) ?>" data-absenden="1">
            <input type="text" name="ort" class="form-control" value="<?= Html::encode($filter['ort']) ?>" placeholder="<?= Html::encode(Texte::t('in_der_naehe')) ?>" aria-label="<?= Html::encode(Texte::t('in_der_naehe')) ?>" data-nx-mk-ort-feld autocomplete="off">
            <input type="hidden" name="lat" value="<?= Html::encode((string)($filter['lat'] ?? '')) ?>" data-nx-mk-ort-lat>
            <input type="hidden" name="lng" value="<?= Html::encode((string)($filter['lng'] ?? '')) ?>" data-nx-mk-ort-lng>
            <select name="km" class="form-control" aria-label="<?= Html::encode(Texte::t('umkreis')) ?>" data-nx-mk-sofort>
                <option value="<?= Suche::OHNE_GRENZE ?>" <?= $filter['km'] === Suche::OHNE_GRENZE ? 'selected' : '' ?>><?= Html::encode(Texte::t('umkreis_alle')) ?></option>
                <?php foreach (Suche::UMKREISE as $km) : ?>
                    <option value="<?= $km ?>" <?= $filter['km'] === $km ? 'selected' : '' ?>><?= sprintf(Html::encode(Texte::t('umkreis_km')), $km) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-default"><i class="fa fa-search"></i> <?= Html::encode(Texte::t('suchen')) ?></button>
            <ul class="nx-mk-ort-treffer" data-nx-mk-ort-liste hidden></ul>
        </div>
    </form>

    <div class="nx-mk-ergebnis-kopf">
        <span><?= Html::encode(sprintf(Texte::t(count($treffer) === 1 ? 'anzahl_eins' : 'anzahl'), count($treffer))) ?>
            <?php if ($basis !== [] && $basis !== ['kreis' => $filter['kreis']]) : ?>
                · <a href="<?= Html::encode(Url::to(array_merge(['/nexus-marktplatz/markt/index'], $kreis !== null ? ['kreis' => $kreis->id] : []))) ?>"><?= Html::encode(Texte::t('filter_weg')) ?></a>
            <?php endif; ?>
        </span>
        <?php if ($karteMoeglich) : ?>
            <span class="nx-mk-ansicht">
                <a href="<?= Html::encode($umschalten('liste')) ?>" class="<?= $ansicht === 'liste' ? 'nx-mk-gewaehlt' : '' ?>" data-pjax-prevent>☰ <?= Html::encode(Texte::t('ansicht_liste')) ?></a>
                <a href="<?= Html::encode($umschalten('karte')) ?>" class="<?= $ansicht === 'karte' ? 'nx-mk-gewaehlt' : '' ?>" data-pjax-prevent>🗺️ <?= Html::encode(Texte::t('ansicht_karte')) ?></a>
            </span>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/abo'])) ?>" class="nx-mk-abo-zeile">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
        <?php foreach (['art', 'kategorie', 'waehrung', 'q', 'ort', 'lat', 'lng', 'km'] as $feld) : ?>
            <?php if (isset($filter[$feld]) && $filter[$feld] !== '' && $filter[$feld] !== 0) : ?>
                <input type="hidden" name="Filter[<?= $feld ?>]" value="<?= Html::encode((string)$filter[$feld]) ?>">
            <?php endif; ?>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-sm btn-default">🔔 <?= Html::encode(Texte::t('abo_knopf')) ?></button>
        <span class="nx-mk-leise"><?= Html::encode(Texte::t('abo_hilfe')) ?></span>
    </form>

    <?php if ($treffer === []) : ?>
        <div class="nx-mk-leer">
            <p><?= Html::encode(Texte::t($basis === [] ? 'leer' : 'leer_filter')) ?></p>
            <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/formular'])) ?>">＋ <?= Html::encode(Texte::t('aufgeben')) ?></a>
        </div>
    <?php elseif ($ansicht === 'karte' && $karteMoeglich) : ?>
        <?php
        $punkte = [];
        $ohneOrt = 0;
        foreach ($treffer as $e) {
            $a = $e['anzeige'];
            if (!$a->hatOrt()) {
                $ohneOrt++;
                continue;
            }
            $punkte[] = ['lat' => (float)$a->lat, 'lng' => (float)$a->lng, 'titel' => $a->titel, 'url' => $a->getUrl(),
                'art' => $a->art, 'ort' => $a->ort, 'kat' => $a->kategorie?->symbol ?? ''];
        }
        ?>
        <div class="nx-mk-karte-gross" data-nx-mk-karte
             data-punkte="<?= Html::encode(json_encode($punkte, JSON_UNESCAPED_UNICODE)) ?>"
             data-kachel="<?= Html::encode(Url::to(['/nexus-karte/karte/kachel'])) ?>"
             data-quelle="<?= Html::encode(Texte::t('kartenquelle')) ?>"
             data-t-biete="<?= Html::encode(Texte::t('biete')) ?>" data-t-suche="<?= Html::encode(Texte::t('suche')) ?>"></div>
        <?php if ($ohneOrt > 0) : ?>
            <p class="nx-mk-leise"><?= Html::encode(sprintf(Texte::t('ohne_ort_n'), $ohneOrt)) ?> <a href="<?= Html::encode($umschalten('liste')) ?>" data-pjax-prevent><?= Html::encode(Texte::t('ansicht_liste')) ?></a></p>
        <?php endif; ?>
    <?php else : ?>
        <div class="nx-mk-raster">
            <?php foreach ($treffer as $e) : ?>
                <?= $this->render('_karte', ['a' => $e['anzeige'], 'km' => $e['km'], 'gemerkt' => in_array((int)$e['anzeige']->id, $gemerkt, true)]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="nx-mk-fusshinweis"><?= Html::encode(Texte::t('fusshinweis')) ?></p>
</div>
