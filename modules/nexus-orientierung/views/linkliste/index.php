<?php

/**
 * Linkliste mit zugeklappten Kategorien (siehe controllers/LinklisteController). Aufbau, Knoepfe und Rechte wie
 * im Original des Moduls linklist (views/linklist/index.php), nur die Links kommen erst beim Aufklappen.
 */

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\linklist\models\Category;
use humhub\widgets\bootstrap\Button;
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
            <?php foreach ($categories as $category) :
                $n = $anzahl[$category->id] ?? 0;
                $inhaltId = 'nx-ll-inhalt-' . $category->id; ?>
                <div id="linklist-category_<?= $category->id ?>"
                     class="panel panel-default panel-linklist-category nx-ll-kategorie" data-id="<?= $category->id ?>">
                    <div class="panel-heading">
                        <div class="heading">
                            <button type="button" class="linklist-category-title nx-ll-kopf" aria-expanded="false"
                                    aria-controls="<?= $inhaltId ?>">
                                <span class="nx-ll-pfeil" aria-hidden="true"></span>
                                <span class="nx-ll-name"><?= Html::encode($category->title) ?></span>
                                <span class="nx-ll-zahl"><?= Html::encode(Texte::t($n === 1 ? 'll_ein_link' : 'll_links', ['{n}' => $n])) ?></span>
                            </button>
                            <?php if ($accessLevel != 0) : ?>
                                <div class="linklist-edit-controls linklist-editable">
                                    <?php if ($accessLevel == 2) : ?>
                                        <?= Button::danger()
                                            ->link($contentContainer->createUrl('/linklist/linklist/delete-category', ['category_id' => $category->id]))
                                            ->icon('trash-o')
                                            ->tooltip(Yii::t('LinklistModule.base', 'Delete category'))
                                            ->action('linklist.removeCategory')
                                            ->confirm(
                                                Yii::t('LinklistModule.base', '<strong>Confirm</strong> category deleting'),
                                                Yii::t('LinklistModule.base', 'Do you really want to delete this category? All connected links will be lost!'),
                                            )
                                            ->cssClass('deleteButton')
                                            ->sm() ?>
                                        <?= Button::primary()->icon('pencil')->sm()
                                            ->tooltip(Yii::t('LinklistModule.base', 'Edit Category'))
                                            ->link($contentContainer->createUrl('/linklist/linklist/edit-category', ['category_id' => $category->id])) ?>
                                    <?php endif; ?>
                                    <?= Button::accent(Yii::t('LinklistModule.base', 'Add link'))
                                        ->link($contentContainer->createUrl('/linklist/linklist/edit-link', ['link_id' => -1, 'category_id' => $category->id]))
                                        ->icon('plus')
                                        ->sm() ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($category->description)) : ?>
                            <div class="linklist-category-description nx-ll-beschreibung"><?= Html::encode($category->description) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body nx-ll-inhalt" id="<?= $inhaltId ?>" hidden
                         data-nx-ll-url="<?= Html::encode($contentContainer->createUrl('/linklist/linklist/kategorie', ['category_id' => $category->id])) ?>"></div>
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
