<?php

/**
 * @var $titel string
 * @var $text string
 */

use humhub\helpers\Html;
use humhub\widgets\SiteLogo;
use nexus\modules\gaeste\assets\GaesteAsset;

GaesteAsset::register($this);
$this->pageTitle = $titel;
?>
<div class="container container-registration nx-gs-zugang">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br>
    <div class="panel panel-default">
        <div class="panel-heading"><strong><?= Html::encode($titel) ?></strong></div>
        <div class="panel-body"><p><?= Html::encode($text) ?></p></div>
    </div>
</div>
