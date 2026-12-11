<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\services\Hilfe;
use nexus\modules\agora\services\Texte;

/* @var $kreis Space */
/* @var $a Antrag */

$inDiskussion = !$a->isNewRecord && $a->status === Antrag::DISCUSSION;
$ziel = $inDiskussion
    ? $kreis->createUrl('/nexus-agora/agora/bearbeiten', ['id' => $a->id])
    : $kreis->createUrl('/nexus-agora/agora/speichern', ['id' => $a->isNewRecord ? 0 : $a->id]);
$titel = $a->isNewRecord ? Texte::t('neuer_antrag') : ($inDiskussion ? Texte::t('antrag_bearbeiten') : Texte::t('entwurf_bearbeiten'));
$zurueck = $a->isNewRecord ? $kreis->createUrl('/nexus-agora/agora/index') : $a->getUrl();
?>
<div class="panel panel-default nx-agora">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'titel' => $titel, 'knoepfe' => null, 'hilfe' => 'antrag']) ?>
        <?= Html::beginForm($ziel, 'post') ?>
            <div class="mb-3">
                <label class="form-label" for="ag-titel"><?= Html::encode(Texte::t('titel')) ?> *</label>
                <input id="ag-titel" class="form-control" name="Antrag[title]" maxlength="190" required value="<?= Html::encode($a->title) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="ag-text"><?= Html::encode(Texte::t('beschreibung')) ?> *</label>
                <textarea id="ag-text" class="form-control" name="Antrag[description]" rows="10" required><?= Html::encode($a->description) ?></textarea>
            </div>
            <?php if ($inDiskussion) : ?>
                <div class="mb-3">
                    <label class="form-label" for="ag-grund"><?= Html::encode(Texte::t('grund')) ?></label>
                    <input id="ag-grund" class="form-control" name="grund" maxlength="500">
                </div>
                <p class="nx-ag-klein"><?= Html::encode(Texte::t('bearbeiten_hinweis')) ?></p>
                <button class="btn btn-primary" type="submit"><?= Html::encode(Texte::t('aenderung_speichern')) ?></button>
            <?php else : ?>
                <div class="mb-3">
                    <label class="form-label" for="ag-kat"><?= Html::encode(Texte::t('kategorie')) ?></label>
                    <select id="ag-kat" class="form-select form-control" name="Antrag[category]">
                        <option value=""><?= Html::encode(Texte::t('kategorie_keine')) ?></option>
                        <?php foreach (Antrag::KATEGORIEN as $k => $symbol) : ?>
                            <option value="<?= $k ?>"<?= $a->category === $k ? ' selected' : '' ?>><?= $symbol ?> <?= Html::encode(Texte::t('kat_' . $k)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <fieldset class="mb-3">
                    <legend class="form-label" style="font-size:inherit"><?= Html::encode(Texte::t('abstimmungsart')) ?> <?= Hilfe::info('stichwahl') ?></legend>
                    <?php $istAuswahl = $a->votingMode === Antrag::SINGLE_CHOICE; ?>
                    <div><label><input type="radio" name="Antrag[votingMode]" value="YES_NO_ABSTAIN" data-agora-art<?= $istAuswahl ? '' : ' checked' ?>> <?= Html::encode(Texte::t('art_YES_NO_ABSTAIN')) ?></label></div>
                    <div><label><input type="radio" name="Antrag[votingMode]" value="SINGLE_CHOICE" data-agora-art<?= $istAuswahl ? ' checked' : '' ?>> <?= Html::encode(Texte::t('art_SINGLE_CHOICE')) ?></label></div>
                </fieldset>
                <?php
                $optionen = $a->isNewRecord ? [] : array_map(fn($o) => $o->label, $a->optionen);
                while (count($optionen) < 2) { $optionen[] = ''; }
                ?>
                <fieldset class="mb-3 nx-ag-optionen"<?= $istAuswahl ? '' : ' hidden' ?>>
                    <legend class="form-label" style="font-size:inherit"><?= Html::encode(Texte::t('optionen')) ?> *</legend>
                    <p class="nx-ag-klein"><?= Html::encode(Texte::t('optionen_hilfe')) ?></p>
                    <div class="nx-ag-optionsliste">
                        <?php foreach ($optionen as $i => $label) : ?>
                            <input class="form-control mb-2" name="Antrag[options][]" maxlength="190" value="<?= Html::encode($label) ?>" placeholder="<?= Html::encode(Texte::t('option_platzhalter', ['{n}' => $i + 1])) ?>" aria-label="<?= Html::encode(Texte::t('option_platzhalter', ['{n}' => $i + 1])) ?>">
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-light btn-sm" data-agora-option-dazu data-agora-platzhalter="<?= Html::encode(Texte::t('option_platzhalter', ['{n}' => '{n}'])) ?>">＋ <?= Html::encode(Texte::t('option_hinzufuegen')) ?></button>
                </fieldset>
                <p class="nx-ag-hinweis"><?= Html::encode(Texte::t('entwurf_hinweis')) ?></p>
                <button class="btn btn-primary" type="submit"><?= Html::encode(Texte::t('als_entwurf')) ?></button>
            <?php endif; ?>
            <?= Html::a(Html::encode(Texte::t('abbrechen')), $zurueck, ['class' => 'btn btn-light']) ?>
        <?= Html::endForm() ?>
    </div>
</div>
