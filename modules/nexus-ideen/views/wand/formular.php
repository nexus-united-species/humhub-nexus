<?php

use humhub\helpers\Html;
use humhub\modules\file\widgets\FilePreview;
use humhub\modules\file\widgets\UploadButton;
use humhub\modules\file\widgets\UploadProgress;
use nexus\modules\ideen\models\Idee;
use nexus\modules\ideen\services\Texte;

/* @var humhub\modules\space\models\Space $kreis */
/* @var Idee $idee */

$neu = $idee->isNewRecord;
$ziel = $kreis->createUrl('/nexus-ideen/wand/speichern', $neu ? [] : ['id' => $idee->id]);
$fehler = $idee->getFirstErrors();
?>
<div class="panel panel-default nx-id">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'zurueck' => Texte::t('zur_wand')]) ?>
        <h1 class="nx-id-h1"><?= Html::encode(Texte::t($neu ? 'aufhaengen' : 'zettel_aendern')) ?></h1>
        <?php if ($neu) : ?>
            <p class="nx-id-untertitel"><?= Html::encode(Texte::t('formular_hinweis')) ?></p>
        <?php endif; ?>

        <?php if ($fehler !== []) : ?>
            <div class="nx-id-meldung nx-id-meldung-fehler"><?= Html::encode(implode(' ', $fehler)) ?></div>
        <?php endif; ?>

        <?= Html::beginForm($ziel, 'post', ['class' => 'nx-id-formular', 'id' => 'nx-id-formular']) ?>
        <div class="mb-3">
            <label class="form-label" for="nx-id-f-titel"><?= Html::encode(Texte::t('f_titel')) ?></label>
            <input type="text" id="nx-id-f-titel" name="titel" class="form-control" maxlength="150" required
                   value="<?= Html::encode($idee->titel) ?>" placeholder="<?= Html::encode(Texte::t('f_titel_beispiel')) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="nx-id-f-text"><?= Html::encode(Texte::t('f_text')) ?></label>
            <textarea id="nx-id-f-text" name="text" class="form-control" rows="6" maxlength="5000"
                      placeholder="<?= Html::encode(Texte::t('f_text_beispiel')) ?>"><?= Html::encode((string)$idee->text) ?></textarea>
        </div>
        <fieldset class="mb-3">
            <legend class="form-label"><?= Html::encode(Texte::t('f_farbe')) ?></legend>
            <div class="nx-id-farbwahl">
                <?php foreach (Idee::FARBEN as $f) : ?>
                    <label class="nx-id-farbknopf nx-id-farbe-<?= $f ?>">
                        <input type="radio" name="farbe" value="<?= $f ?>" <?= $idee->farbe === $f ? 'checked' : '' ?>>
                        <span><?= Html::encode(Texte::t('farbe_' . $f)) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="mb-3">
            <span class="form-label d-block"><?= Html::encode(Texte::t('f_bild')) ?></span>
            <?= UploadButton::widget([
                'id' => 'nx_id_upload',
                'label' => Texte::t('f_bild_knopf'),
                'tooltip' => false,
                'submitName' => 'fileList[]',
                'progress' => '#nx_id_upload_progress',
                'preview' => '#nx_id_upload_preview',
                'dropZone' => '#nx-id-formular',
                'max' => 3,
                'cssButtonClass' => 'btn-sm btn-light',
            ]) ?>
            <?= UploadProgress::widget(['id' => 'nx_id_upload_progress']) ?>
            <?= FilePreview::widget([
                'id' => 'nx_id_upload_preview',
                'items' => $neu ? [] : $idee->fileManager->findAll(),
                'edit' => true,
                'options' => ['style' => 'margin-top:10px'],
            ]) ?>
        </div>
        <div class="nx-id-knoepfe">
            <button type="submit" class="btn btn-primary"><?= Html::encode(Texte::t($neu ? 'aufhaengen_knopf' : 'speichern')) ?></button>
            <?= Html::a(Html::encode(Texte::t('abbrechen')), $neu ? $kreis->createUrl('/nexus-ideen/wand/index') : $idee->getUrl(), ['class' => 'btn btn-light']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>
