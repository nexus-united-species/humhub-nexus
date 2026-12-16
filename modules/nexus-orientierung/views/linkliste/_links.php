<?php

/** Links einer Kategorie, Darstellung wie im Original des Moduls linklist (views/linklist/index.php) */

use humhub\modules\comment\widgets\CommentLink;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\widgets\ContentObjectLinks;
use humhub\modules\like\widgets\LikeLink;
use humhub\modules\linklist\models\Category;
use humhub\modules\linklist\models\Link;
use humhub\widgets\bootstrap\Button;
use yii\helpers\Html;

/* @var ContentContainerActiveRecord $contentContainer */
/* @var Category $category */
/* @var Link[] $links */
/* @var int $accessLevel */
?>
<ul class="linklist-links">
    <?php foreach ($links as $link) : ?>
        <li class="linklist-link" id="linklist-link_<?= $link->id ?>" data-id="<?= $link->id ?>">
            <div class="linklist-link-main">
                <?= Html::a(
                    '<span class="title">' . Html::encode($link->title) . '</span>' .
                    '<div class="link-description">' . Html::encode($link->description) . '</div>',
                    $link->href,
                    ['target' => '_blank', 'rel' => 'noopener']
                ) ?>
                <div class="linklist-interaction-controls">
                    <?= ContentObjectLinks::widget([
                        'object' => $link,
                        'widgetParams' => [CommentLink::class => ['mode' => CommentLink::MODE_POPUP]],
                        'widgetOptions' => [
                            CommentLink::class => ['sortOrder' => 100],
                            LikeLink::class => ['sortOrder' => 200],
                        ],
                        'seperator' => '&middot;',
                    ]) ?>
                </div>
            </div>
            <?php if ($accessLevel == 2 || $accessLevel == 1 && $link->content->created_by == Yii::$app->user->id) : ?>
                <div class="linklist-edit-controls linklist-editable">
                    <?= Button::danger()
                        ->link($contentContainer->createUrl('/linklist/linklist/delete-link', ['category_id' => $category->id, 'link_id' => $link->id]))
                        ->icon('trash-o')
                        ->tooltip(Yii::t('LinklistModule.base', 'Delete link'))
                        ->action('linklist.removeCategory')
                        ->confirm(
                            Yii::t('LinklistModule.base', '<strong>Confirm</strong> link deleting'),
                            Yii::t('LinklistModule.base', 'Do you really want to delete this link?'),
                        )
                        ->cssClass('deleteButton')
                        ->sm() ?>
                    <?= Button::primary()->icon('pencil')->sm()
                        ->tooltip(Yii::t('LinklistModule.base', 'Edit Link'))
                        ->link($contentContainer->createUrl('/linklist/linklist/edit-link', ['link_id' => $link->id, 'category_id' => $category->id])) ?>
                </div>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
