<?php

/**
 * Bibliothek: Hauptthemen mit Unterrubriken, Kategorien zugeklappt (Aufklappen ueber orientierung.js von nexus-orientierung, Klassen nx-ll-*).
 *
 * @var $modul nexus\modules\bibliothek\Module
 * @var $kreis humhub\modules\space\models\Space
 * @var $kategorien humhub\modules\linklist\models\Category[]
 * @var $anzahl array<int,int>
 * @var $istMitglied bool
 */

use nexus\modules\bibliothek\services\Texte;
use yii\helpers\Html;
use yii\helpers\Url;

humhub\modules\linklist\assets\Assets::register($this);
$titel = $modul->text($modul->titel, Texte::t('menue'));
$einleitung = $modul->text($modul->einleitung);
$dank = $modul->text($modul->dank);
$kreisLink = Html::a(Html::encode($kreis->name), $kreis->createUrl('/linklist/linklist/index'));
$orientierungT = fn(string $k) => class_exists(\nexus\modules\orientierung\services\Texte::class) ? \nexus\modules\orientierung\services\Texte::t($k) : '';
?>
<div class="container">
<div class="panel panel-default nx-ll nx-bib" data-nx-ll-schluessel="bibliothek-<?= (int)$kreis->contentcontainer_id ?>"
     data-nx-ll-laden="<?= Html::encode($orientierungT('ll_laden')) ?>" data-nx-ll-fehler="<?= Html::encode($orientierungT('ll_fehler')) ?>">
    <div class="panel-body">
        <h1>📚 <?= Html::encode($titel) ?></h1>
        <?php if ($einleitung !== '') : ?><p class="nx-bib-text"><?= Html::encode($einleitung) ?></p><?php endif; ?>
        <?php if ($dank !== '') : ?><p class="nx-bib-dank">🙏 <?= Html::encode($dank) ?></p><?php endif; ?>
        <p class="nx-bib-leise"><?= $istMitglied ? sprintf(Html::encode(Texte::t('pflegen')), $kreisLink) : sprintf(Html::encode(Texte::t('beitreten')), Html::a(Html::encode($kreis->name), $kreis->getUrl())) ?></p>

        <?php if ($kategorien === []) : ?>
            <p><?= Html::encode(Texte::t('leer')) ?></p>
        <?php else : ?>
            <div class="nx-ll-leiste">
                <span class="nx-ll-tipp"><?= Html::encode($orientierungT('ll_tipp')) ?></span>
                <span class="nx-ll-alle">
                    <button type="button" class="btn btn-sm btn-light" data-nx-ll-alle="auf"><?= Html::encode($orientierungT('ll_alle_auf')) ?></button>
                    <button type="button" class="btn btn-sm btn-light" data-nx-ll-alle="zu"><?= Html::encode($orientierungT('ll_alle_zu')) ?></button>
                </span>
            </div>
            <?php
            // Kategorien ohne lesbare Links fallen weg; Unterrubriken ("Hauptthema – Unterrubrik") unter ihr Hauptthema
            $mitLinks = array_values(array_filter($kategorien, fn($k) => ($anzahl[$k->id] ?? 0) > 0));
            $rubriken = class_exists(\nexus\modules\orientierung\services\Rubriken::class)
                ? \nexus\modules\orientierung\services\Rubriken::gruppieren($mitLinks)
                : array_map(fn($k) => ['art' => 'einzeln', 'kategorie' => $k], $mitLinks);
            $kategorieZeigen = function ($k, string $name) use ($anzahl) {
                $n = $anzahl[$k->id] ?? 0; ?>
                <div class="panel panel-default panel-linklist-category nx-ll-kategorie" data-id="<?= (int)$k->id ?>">
                    <div class="panel-heading">
                        <div class="heading">
                            <button type="button" class="linklist-category-title nx-ll-kopf" aria-expanded="false" aria-controls="nx-bib-<?= (int)$k->id ?>">
                                <span class="nx-ll-pfeil" aria-hidden="true"></span>
                                <span class="nx-ll-name"><?= Html::encode($name) ?></span>
                                <span class="nx-ll-zahl"><?= Html::encode(sprintf(Texte::t('links'), $n)) ?></span>
                            </button>
                        </div>
                        <?php if (!empty($k->description)) : ?>
                            <div class="linklist-category-description nx-ll-beschreibung"><?= Html::encode($k->description) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body nx-ll-inhalt" id="nx-bib-<?= (int)$k->id ?>" hidden
                         data-nx-ll-url="<?= Html::encode(Url::to(['/nexus-bibliothek/bibliothek/kategorie', 'id' => $k->id])) ?>"></div>
                </div>
            <?php }; ?>
            <div class="linklist-categories">
                <?php foreach ($rubriken as $r) :
                    if ($r['art'] === 'einzeln') {
                        $kategorieZeigen($r['kategorie'], (string)$r['kategorie']->title);
                        continue;
                    }
                    $summe = array_sum(array_map(fn($e) => $anzahl[$e['kategorie']->id] ?? 0, $r['eintraege'])); ?>
                    <div class="panel panel-default panel-linklist-category nx-ll-kategorie nx-ll-gruppe" data-id="<?= Html::encode($r['schluessel']) ?>">
                        <div class="panel-heading">
                            <div class="heading">
                                <button type="button" class="linklist-category-title nx-ll-kopf" aria-expanded="false" aria-controls="nx-bib-<?= Html::encode($r['schluessel']) ?>">
                                    <span class="nx-ll-pfeil" aria-hidden="true"></span>
                                    <span class="nx-ll-name"><?= Html::encode($r['titel']) ?></span>
                                    <span class="nx-ll-zahl"><?= Html::encode($orientierungT('ll_rubriken') === '' ? sprintf(Texte::t('links'), $summe)
                                        : str_replace('{n}', (string)count($r['eintraege']), $orientierungT('ll_rubriken')) . ' · ' . sprintf(Texte::t('links'), $summe)) ?></span>
                                </button>
                            </div>
                            <?php if ($r['beschreibung'] !== '') : ?>
                                <div class="linklist-category-description nx-ll-beschreibung"><?= Html::encode($r['beschreibung']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="panel-body nx-ll-inhalt nx-ll-unter" id="nx-bib-<?= Html::encode($r['schluessel']) ?>" hidden>
                            <?php foreach ($r['eintraege'] as $e) {
                                $kategorieZeigen($e['kategorie'], $e['name']);
                            } ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
<?php $this->registerCss('.nx-bib h1{margin-top:0}.nx-bib-text{font-size:1.05rem;line-height:1.55}.nx-bib-dank{padding:.6rem .85rem;border-left:4px solid #D4AF37;border-radius:8px;background:rgba(212,175,55,.12)}.nx-bib-leise{color:var(--bs-secondary-color,#6c757d)}'); ?>
