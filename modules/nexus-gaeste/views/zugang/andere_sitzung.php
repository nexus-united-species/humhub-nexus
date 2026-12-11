<?php

/**
 * @var $name string
 * @var $gast string
 * @var $t string
 */

use humhub\helpers\Html;
use humhub\widgets\SiteLogo;
use nexus\modules\gaeste\assets\GaesteAsset;
use nexus\modules\gaeste\services\Texte;
use yii\helpers\Url;

GaesteAsset::register($this);
$this->pageTitle = Texte::t('andere_titel');
?>
<div class="container container-registration nx-gs-zugang">
    <?= SiteLogo::widget(['place' => SiteLogo::PLACE_LOGIN]) ?>
    <br>
    <div class="panel panel-default">
        <div class="panel-heading"><strong><?= Html::encode(Texte::t('andere_titel')) ?></strong></div>
        <div class="panel-body">
            <p><?= Html::encode(Texte::t('andere', ['{name}' => $name, '{gast}' => $gast])) ?></p>
            <p><?= Html::encode(Texte::t('andere_hinweis')) ?></p>
            <?= Html::beginForm(['/nexus-gaeste/zugang/fortfahren'], 'post') ?>
                <input type="hidden" name="t" value="<?= Html::encode($t) ?>">
                <button type="submit" class="btn btn-primary" style="width:100%;margin-bottom:8px"><?= Html::encode(Texte::t('andere_weiter', ['{gast}' => $gast])) ?></button>
            <?= Html::endForm() ?>
            <a class="btn btn-default" style="width:100%" href="<?= Html::encode(Url::home()) ?>"><?= Html::encode(Texte::t('andere_zurueck')) ?></a>
        </div>
    </div>
</div>
