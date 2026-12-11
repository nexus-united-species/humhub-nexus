<?php

/**
 * @var $g nexus\modules\gaeste\models\GastEintrag
 * @var $link string
 * @var $fehler string|null
 */

use humhub\helpers\Html;
use nexus\modules\gaeste\assets\GaesteAsset;
use nexus\modules\gaeste\services\Texte;

GaesteAsset::register($this);
$this->pageTitle = Texte::t('charta_titel');
?>
<div class="container nx-gs-zugang" style="margin-top:20px">
    <div class="panel panel-default">
        <div class="panel-heading"><strong>🌱 <?= Html::encode(Texte::t('charta_titel')) ?></strong></div>
        <div class="panel-body">
            <?php if ($fehler) : ?><div class="alert alert-danger"><?= Html::encode($fehler) ?></div><?php endif; ?>
            <p><?= Html::encode(Texte::t('charta_text', ['{name}' => $g->user->profile->firstname ?? $g->user->displayName, '{kreis}' => $g->kreis->name])) ?></p>
            <?php if ($link !== '') : ?>
                <p><a class="btn btn-default" href="<?= Html::encode($link) ?>" target="_blank" rel="noopener">📜 <?= Html::encode(Texte::t('charta_lesen')) ?></a></p>
            <?php endif; ?>
            <p class="nx-gs-leise"><?= Html::encode(Texte::t('charta_als_gast')) ?></p>
            <?= Html::beginForm(['/nexus-gaeste/zugang/charta'], 'post') ?>
                <label class="nx-gs-haken"><input type="checkbox" name="charta" value="1" required> <span><?= Html::encode(Texte::t('charta_haken')) ?></span></label>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%"><?= Html::encode(Texte::t('charta_knopf')) ?></button>
            <?= Html::endForm() ?>
        </div>
    </div>
</div>
