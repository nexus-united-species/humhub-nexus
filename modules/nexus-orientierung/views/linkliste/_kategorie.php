<?php

/**
 * Eine zugeklappte Kategorie der Linkliste (aus index.php, auch innerhalb eines Hauptthemas).
 */

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\linklist\models\Category;
use humhub\widgets\bootstrap\Button;
use nexus\modules\orientierung\services\Texte;
use yii\helpers\Html;

/* @var ContentContainerActiveRecord $contentContainer */
/* @var Category $category */
/* @var string $name */
/* @var int $n */
/* @var int $accessLevel */

$inhaltId = 'nx-ll-inhalt-' . $category->id;
?>
<div id="linklist-category_<?= $category->id ?>"
     class="panel panel-default panel-linklist-category nx-ll-kategorie" data-id="<?= $category->id ?>">
    <div class="panel-heading">
        <div class="heading">
            <button type="button" class="linklist-category-title nx-ll-kopf" aria-expanded="false"
                    aria-controls="<?= $inhaltId ?>">
                <span class="nx-ll-pfeil" aria-hidden="true"></span>
                <span class="nx-ll-name"><?= Html::encode($name) ?></span>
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
            
