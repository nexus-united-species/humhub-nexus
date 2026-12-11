<?php

/**
 * @var $g nexus\modules\gaeste\models\GastEintrag
 * @var $email string
 * @var $fehler string|null
 * @var $registrieren string
 */

use humhub\helpers\Html;
use nexus\modules\gaeste\assets\GaesteAsset;
use nexus\modules\gaeste\services\Texte;

GaesteAsset::register($this);
$this->pageTitle = Texte::t('aufstieg_titel');
?>
<div class="container nx-gs-zugang" style="margin-top:20px">
    <div class="panel panel-default">
        <div class="panel-heading"><strong>🌱 <?= Html::encode(Texte::t('aufstieg_titel')) ?></strong></div>
        <div class="panel-body">
            <p><?= Html::encode(Texte::t('aufstieg_text')) ?></p>
            <?php if ($fehler) : ?><div class="alert alert-danger"><?= Html::encode($fehler) ?></div><?php endif; ?>

            <h4 style="margin-top:16px"><?= Html::encode(Texte::t('aufstieg_schritt1')) ?></h4>
            <?= Html::beginForm(['/nexus-gaeste/zugang/aufstieg'], 'post') ?>
                <input class="form-control" type="email" name="email" required maxlength="150" value="<?= Html::encode($email) ?>" aria-label="<?= Html::encode(Texte::t('aufstieg_schritt1')) ?>">
                <div class="nx-gs-leise" style="margin:4px 0 8px"><?= Html::encode(Texte::t('aufstieg_email_hinweis')) ?></div>
                <button type="submit" class="btn btn-default"><?= Html::encode(Texte::t('aufstieg_email_knopf')) ?></button>
            <?= Html::endForm() ?>

            <?php if ($email !== '') : ?>
                <h4 style="margin-top:20px"><?= Html::encode(Texte::t('aufstieg_schritt2')) ?></h4>
                <p><?= Html::encode(Texte::t('aufstieg_schritt2_text')) ?></p>
                <p style="font-size:1.15rem;font-weight:700;text-align:center;word-break:break-all"><?= Html::encode($email) ?></p>
                <?php if ($registrieren !== '') : ?>
                    <a class="btn btn-primary btn-lg" style="width:100%" href="<?= Html::encode($registrieren) ?>"><?= Html::encode(Texte::t('aufstieg_knopf')) ?></a>
                    <p class="nx-gs-leise" style="margin-top:10px"><?= Html::encode(Texte::t('aufstieg_danach')) ?></p>
                <?php else : ?>
                    <div class="alert alert-warning"><?= Html::encode(Texte::t('aufstieg_kein_link')) ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
