<?php

/**
 * Oeffentliche Seite des Kalenders (ohne Anmeldung). Rahmen, Stil, Einladung und Fusszeile: nexus-teilen.
 *
 * @var $t array            Texte des Moduls nexus-teilen
 * @var $adresse string     Adresse dieser Seite (zum Weitergeben)
 * @var $megabyte int
 * @var $imPortal string|null
 * @var $skript string      weitergeben.js
 */

use humhub\helpers\Html;
use nexus\modules\kalender\services\Texte;
use yii\helpers\Url;

$titel = Texte::titel();
?>
<style>
    .nx-kal-knoepfe { display: flex; flex-wrap: wrap; gap: 10px; margin: 18px 0 6px; }
    .nx-kal-knopf { display: inline-flex; align-items: center; gap: 6px; background: var(--gold); color: var(--navy); font: inherit; font-weight: 700;
        text-decoration: none; padding: 11px 20px; border-radius: 8px; border: 0; cursor: pointer; }
    .nx-kal-knopf:hover, .nx-kal-knopf:focus { background: #e6c45a; }
    .nx-kal-knopf.leise { background: transparent; border: 1px solid var(--navy); color: var(--navy); }
    .nx-kal-knopf.leise:hover, .nx-kal-knopf.leise:focus { background: #f3f1ea; }
    .nx-kal-klein { font-size: 14px; color: var(--leise); margin: 4px 0 0; }
    .nx-kal-feld { margin-top: 10px; }
    .nx-kal-feld input { width: 100%; padding: 8px 10px; font: inherit; border: 1px solid #d1d5db; border-radius: 6px; }
    .nx-kal-rahmen { display: block; width: 100%; height: 82vh; min-height: 520px; border: 0; border-radius: 8px; margin-top: 18px; background: #e9e7df; }
</style>
<article class="karte">
    <div class="herkunft">N.E.X.U.S.</div>
    <h1 class="titel"><?= Html::encode($titel) ?></h1>
    <p><?= Html::encode(Texte::t('oeffentlich_text')) ?></p>

    <div class="nx-kal-knoepfe">
        <a class="nx-kal-knopf" href="<?= Html::encode(Url::to(['herunterladen'])) ?>" download>⬇ <?= Html::encode(Texte::t('herunterladen')) ?></a>
        <button type="button" class="nx-kal-knopf leise" data-nx-kal-teilen="<?= Html::encode($adresse) ?>"
                data-nx-kal-titel="<?= Html::encode($titel) ?>" data-nx-kal-feld="nx-kal-feld"
                data-nx-kal-kopiert="<?= Html::encode(Texte::t('link_kopiert')) ?>">🔗 <span class="nx-kal-beschriftung"><?= Html::encode(Texte::t('link_teilen')) ?></span></button>
    </div>
    <p class="nx-kal-klein"><?= Html::encode(sprintf(Texte::t('herunterladen_hinweis'), $megabyte)) ?></p>
    <div id="nx-kal-feld" class="nx-kal-feld" hidden>
        <label for="nx-kal-link" class="nx-kal-klein"><?= Html::encode(Texte::t('link_feld')) ?></label>
        <input id="nx-kal-link" type="text" readonly value="<?= Html::encode($adresse) ?>">
    </div>

    <iframe class="nx-kal-rahmen" src="<?= Html::encode(Url::to(['inhalt'])) ?>" title="<?= Html::encode($titel) ?>"></iframe>
    <p class="nx-kal-klein"><a href="<?= Html::encode(Url::to(['inhalt'])) ?>" target="_blank" rel="noopener"><?= Html::encode(Texte::t('neuer_tab')) ?></a></p>
</article>
<?= $this->render('@nexus-teilen/views/lesen/_fuss', ['t' => $t, 'imPortal' => $imPortal]) ?>
<script <?= Html::nonce() ?>><?= $skript ?></script>
