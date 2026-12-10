<?php
/**
 * Kreis-Uebersicht mit Gruppen-Ueberschriften (Theme-Ueberschreibung von
 * modules/space/views/spaces/index.php).
 *
 * Die Gruppe ergibt sich aus der Sortierzahl (sort_order) des Kreises -- die gibt es ohnehin,
 * damit die Reihenfolge fest ist. Ein neuer Kreis landet von selbst in der passenden Gruppe.
 * Ueberschriften erscheinen nur in der Standard-Sortierung ("sortOrder"); wer nach Name oder
 * Datum sortiert, sieht die normale Kachelreihe.
 *
 * Grenzen anpassen: $gruppen unten (ab welcher Sortierzahl beginnt welche Gruppe).
 *
 * Kreise ab Sortierzahl $ablageAb sind reine Ablagen (z. B. der Kreis hinter dem Marktplatz-Modul): Sie erscheinen
 * hier nie, auch nicht bei anderer Sortierung. Erreichbar bleiben sie ueber ihre Adresse.
 */

use humhub\assets\CardsAsset;
use humhub\helpers\Html;
use humhub\helpers\ThemeHelper;
use humhub\modules\space\components\SpaceDirectoryQuery;
use humhub\modules\space\widgets\SpaceDirectoryCard;
use humhub\modules\space\widgets\SpaceDirectoryFilters;
use humhub\modules\space\widgets\SpaceDirectoryHeadingButtons;
use yii\web\View;

/* @var $this View */
/* @var $spaces SpaceDirectoryQuery */

CardsAsset::register($this);

// Alle Kreise in einem Rutsch laden: HumHub laedt sonst 25 je Portion nach (space/spaces/load-more),
// und das Nachladen baut die Karten im Programmcode -- ohne diese Vorlage, also ohne Ueberschriften.
// Mit dem 26. Kreis rutschten "Themen" und "Intern" so unter "Vor Ort" (Oktober 2026). Die Abfrage
// liest dieselben Filter (Suche, Teilnahme, Sortierung) wie die des Controllers.
// Bewusst keine Konstante: im Worker-Modus wird die Vorlage mehrfach im selben Prozess eingebunden.
$kreiseJeSeite = 500;
$spaces = new SpaceDirectoryQuery(['pageSize' => $kreiseJeSeite]);

// [ab Sortierzahl => Ueberschrift], aufsteigend.
$gruppen = [
    0 => 'Ankommen & Orientieren',
    10 => 'Arbeitskreise',
    200 => 'Vor Ort',
    300 => 'Themen',
    900 => 'Intern',
];

// Ab dieser Sortierzahl: Ablage-Kreis, nie in der Uebersicht
$ablageAb = 9000;

$gruppeVon = static function (int $sortOrder) use ($gruppen): string {
    $name = '';
    foreach ($gruppen as $ab => $titel) {
        if ($sortOrder >= $ab) {
            $name = $titel;
        }
    }
    return $name;
};
$mitGruppen = SpaceDirectoryFilters::getValue('sort') === 'sortOrder';
$letzteGruppe = null;
?>
<style>
    /* .row.cards > … statt nur der Klasse: Bootstraps ".row > *" setzt sonst den Innenabstand auf 0
       (gx-0), und der erste Buchstabe wird am linken Rand abgeschnitten. */
    .row.cards > .nexus-kreis-gruppe {
        width: 100%;
        margin: 1.6rem 0 .6rem;
        padding: 0 1.25rem .45rem;
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        border-bottom: 4px solid #D4AF37;
    }
    .row.cards > .nexus-kreis-gruppe:first-child { margin-top: .4rem; }
</style>
<div class="panel panel-default">

    <div class="panel-heading">
        <?= Yii::t('SpaceModule.base', '<strong>Spaces</strong>'); ?>
        <?= SpaceDirectoryHeadingButtons::widget() ?>
    </div>

    <div class="panel-body">
        <?= SpaceDirectoryFilters::widget(); ?>
    </div>

</div>

<div class="container<?= ThemeHelper::isFluid() ? '-fluid' : '' ?> gx-0 overflow-x-hidden">
    <div class="row cards" aria-live="polite" aria-atomic="false">
        <?php if (!$spaces->exists()): ?>
            <div class="col-lg-12">
                <div class="panel panel-default">
                    <div class="panel-body">
                        <p role="status" aria-live="polite" class="m-0">
                            <strong><?= Yii::t('SpaceModule.base', 'No results found!') ?></strong><br>
                            <?= Yii::t('SpaceModule.base', 'Try other keywords or remove filters.') ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($spaces->with('contentContainerRecord')->all() as $space) : ?>
            <?php if ((int)$space->sort_order >= $ablageAb) {
                continue;
            } ?>
            <?php if ($mitGruppen) : ?>
                <?php $gruppe = $gruppeVon((int)$space->sort_order); ?>
                <?php if ($gruppe !== '' && $gruppe !== $letzteGruppe) : ?>
                    <div class="col-12 nexus-kreis-gruppe"><?= Html::encode($gruppe) ?></div>
                    <?php $letzteGruppe = $gruppe; ?>
                <?php endif; ?>
            <?php endif; ?>
            <?= SpaceDirectoryCard::widget(['space' => $space]); ?>
        <?php endforeach; ?>
    </div>
</div>

<?php if (!$spaces->isLastPage()) : ?>
    <?= Html::tag('div', '', [
        'class' => 'cards-end',
        'role' => 'status',
        'aria-label' => Yii::t('SpaceModule.base', 'Loading more spaces'),
        'aria-live' => 'polite',
        'data-current-page' => $spaces->pagination->getPage() + 1,
        'data-total-pages' => $spaces->pagination->getPageCount(),
    ]) ?>
<?php endif; ?>
