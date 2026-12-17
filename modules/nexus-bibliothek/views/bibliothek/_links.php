<?php

/** Links einer Kategorie, nur lesen (Gefaellt mir und Kommentare wie in der Linkliste) */

use humhub\modules\comment\widgets\CommentLink;
use humhub\modules\content\widgets\ContentObjectLinks;
use humhub\modules\like\widgets\LikeLink;
use yii\helpers\Html;

/* @var $links humhub\modules\linklist\models\Link[] */
?>
<ul class="linklist-links">
    <?php foreach ($links as $link) : ?>
        <li class="linklist-link">
            <div class="linklist-link-main">
                <?= Html::a('<span class="title">' . Html::encode($link->title) . '</span><div class="link-description">' . Html::encode($link->description) . '</div>',
                    $link->href, ['target' => '_blank', 'rel' => 'noopener']) ?>
                <div class="linklist-interaction-controls">
                    <?= ContentObjectLinks::widget([
                        'object' => $link,
                        'widgetParams' => [CommentLink::class => ['mode' => CommentLink::MODE_POPUP]],
                        'widgetOptions' => [CommentLink::class => ['sortOrder' => 100], LikeLink::class => ['sortOrder' => 200]],
                        'seperator' => '&middot;',
                    ]) ?>
                </div>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
