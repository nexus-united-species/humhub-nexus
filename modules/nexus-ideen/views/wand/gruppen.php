<?php

use humhub\helpers\Html;
use nexus\modules\ideen\models\Gruppe;
use nexus\modules\ideen\services\Texte;

/* @var humhub\modules\space\models\Space $kreis */
/* @var Gruppe[] $gruppen */
/* @var array<int, int> $anzahl */

$u = fn(string $aktion, array $p = []) => $kreis->createUrl('/nexus-ideen/wand/' . $aktion, $p);
?>
<div class="panel panel-default nx-id">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'zurueck' => Texte::t('zur_wand')]) ?>
        <h1 class="nx-id-h1"><?= Html::encode(Texte::t('gruppen_ordnen')) ?></h1>
        <p class="nx-id-untertitel"><?= Html::encode(Texte::t('gruppen_hinweis')) ?></p>

        <ol class="nx-id-gruppenliste">
            <?php foreach ($gruppen as $i => $g) : ?>
                <li class="nx-id-gruppenzeile">
                    <?= Html::beginForm($u('gruppe-speichern', ['g' => $g->id]), 'post', ['class' => 'nx-id-zeile']) ?>
                    <input type="text" name="name" class="form-control form-control-sm" maxlength="80"
                           value="<?= Html::encode((string)$g->name) ?>"
                           placeholder="<?= Html::encode($g->schluessel !== null ? Texte::t('gruppe_' . $g->schluessel) : '') ?>"
                           aria-label="<?= Html::encode(Texte::t('gruppe_name')) ?>">
                    <label class="nx-id-klein"><input type="checkbox" name="eingeklappt" value="1" <?= $g->eingeklappt ? 'checked' : '' ?>> <?= Html::encode(Texte::t('eingeklappt')) ?></label>
                    <span class="nx-id-klein"><?= Html::encode(Texte::t('n_zettel', ['{n}' => $anzahl[(int)$g->id] ?? 0])) ?></span>
                    <button type="submit" class="btn btn-sm btn-light"><?= Html::encode(Texte::t('speichern')) ?></button>
                    <?= Html::endForm() ?>
                    <div class="nx-id-zeile">
                        <?php if ($i > 0) : ?>
                            <?= Html::beginForm($u('gruppe-schieben', ['g' => $g->id]), 'post', ['class' => 'nx-id-inline']) ?>
                            <input type="hidden" name="richtung" value="hoch">
                            <button type="submit" class="btn btn-sm btn-light" title="<?= Html::encode(Texte::t('hoch')) ?>" aria-label="<?= Html::encode(Texte::t('hoch')) ?>">↑</button>
                            <?= Html::endForm() ?>
                        <?php endif; ?>
                        <?php if ($i < count($gruppen) - 1) : ?>
                            <?= Html::beginForm($u('gruppe-schieben', ['g' => $g->id]), 'post', ['class' => 'nx-id-inline']) ?>
                            <input type="hidden" name="richtung" value="runter">
                            <button type="submit" class="btn btn-sm btn-light" title="<?= Html::encode(Texte::t('runter')) ?>" aria-label="<?= Html::encode(Texte::t('runter')) ?>">↓</button>
                            <?= Html::endForm() ?>
                        <?php endif; ?>
                        <?php if (count($gruppen) > 1) : ?>
                            <?= Html::beginForm($u('gruppe-loeschen', ['g' => $g->id]), 'post', ['class' => 'nx-id-inline', 'data-nx-id-frage' => Texte::t('f_gruppe_loeschen')]) ?>
                            <button type="submit" class="btn btn-sm btn-light">🗑 <?= Html::encode(Texte::t('loeschen')) ?></button>
                            <?= Html::endForm() ?>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if (count($gruppen) < Gruppe::MAX_JE_KREIS) : ?>
            <h2 class="nx-id-h2"><?= Html::encode(Texte::t('neue_gruppe')) ?></h2>
            <?= Html::beginForm($u('gruppe-speichern'), 'post', ['class' => 'nx-id-zeile']) ?>
            <input type="text" name="name" class="form-control form-control-sm" maxlength="80" required
                   aria-label="<?= Html::encode(Texte::t('gruppe_name')) ?>" placeholder="<?= Html::encode(Texte::t('gruppe_beispiel')) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= Html::encode(Texte::t('anlegen')) ?></button>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </div>
</div>
