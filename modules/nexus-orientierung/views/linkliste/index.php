<?php

/**
 * Linkliste mit zugeklappten Kategorien (siehe controllers/LinklisteController). Aufbau, Knoepfe und Rechte wie
 * im Original des Moduls linklist (views/linklist/index.php), nur die Links kommen erst beim Aufklappen.
 */

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\linklist\models\Category;
use humhub\widgets\bootstrap\Button;
use nexus\modules\orientierung\services\Rubriken;
use nexus\modules\orientierung\services\Texte;
use yii\helpers\Html;

/* @var ContentContainerActiveRecord $contentContainer */
/* @var Category[] $categories */
/* @var array<int,int> $anzahl */
/* @var int $accessLevel */

humhub\modules\linklist\assets\Assets::register($this);
?>
<div class="panel panel-default nx-ll" data-nx-ll-schluessel="<?= Html::encode($contentContainer->contentcontainer_id) ?>"
     data-nx-ll-laden="<?= Html::encode(Texte::t('ll_laden')) ?>"
     data-nx-ll-fehler="<?= Html::encode(Texte::t('ll_fehler')) ?>">
    <div class="panel-body">
        <div class="nx-ll-leiste">
            <span class="nx-ll-tipp"><?= Html::encode(Texte::t('ll_tipp')) ?></span>
            <span class="nx-ll-alle">
                <button type="button" class="btn btn-sm btn-light" data-nx-ll-alle="auf"><?= Html::encode(Texte::t('ll_alle_auf')) ?></button>
                <button type="button" class="btn btn-sm btn-light" data-nx-ll-alle="zu"><?= Html::encode(Texte::t('ll_alle_zu')) ?></button>
            </span>
        </div>

        <div class="linklist-categories">
            <?php foreach (Rubriken::gruppieren($categories) as $eintrag) :
                if ($eintrag['art'] === 'einzeln') {
                    $k = $eintrag['kategorie'];
                    echo $this->render('@nexus-orientierung/views/linkliste/_kategorie', ['contentContainer' => $contentContainer,
                        'category' => $k, 'name' => (string)$k->title, 'n' => $anzahl[$k->id] ?? 0, 'accessLevel' => $accessLevel]);
                    continue;
                }
                $summe = array_sum(array_map(fn($e) => $anzahl[$e['kategorie']->id] ?? 0, $eintrag['eintraege']));
                $gruppeId = 'nx-ll-inhalt-' . $eintrag['schluessel']; ?>
                <div class="panel panel-default panel-linklist-category nx-ll-kategorie nx-ll-gruppe" data-id="<?= Html::encode($eintrag['schluessel']) ?>">
                    <div class="panel-heading">
                        <div class="heading">
                            <button type="button" class="linklist-category-title nx-ll-kopf" aria-expanded="false" aria-controls="<?= $gruppeId ?>">
                                <span class="nx-ll-pfeil" aria-hidden="true"></span>
                                <span class="nx-ll-name"><?= Html::encode($eintrag['titel']) ?></span>
                                <span class="nx-ll-zahl"><?= Html::encode(Texte::t('ll_rubriken', ['{n}' => count($eintrag['eintraege'])]) . ' · ' . Texte::t($summe === 1 ? 'll_ein_link' : 'll_links', ['{n}' => $summe])) ?></span>
                            </button>
                        </div>
                        <?php if ($eintrag['beschreibung'] !== '') : ?>
                            <div class="linklist-category-description nx-ll-beschreibung"><?= Html::encode($eintrag['beschreibung']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body nx-ll-inhalt nx-ll-unter" id="<?= $gruppeId ?>" hidden>
                        <?php foreach ($eintrag['eintraege'] as $e) {
                            echo $this->render('@nexus-orientierung/views/linkliste/_kategorie', ['contentContainer' => $contentContainer,
                                'category' => $e['kategorie'], 'name' => $e['name'], 'n' => $anzahl[$e['kategorie']->id] ?? 0, 'accessLevel' => $accessLevel]);
                        } ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($accessLevel == 2) : ?>
            <div class="linklist-add-category linklist-editable">
                <?= Button::primary(Yii::t('LinklistModule.base', 'Add Category'))
                    ->link($contentContainer->createUrl('/linklist/linklist/edit-category', ['category_id' => -1])) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
