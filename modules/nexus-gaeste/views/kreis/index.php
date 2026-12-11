<?php

/**
 * @var $kreis humhub\modules\space\models\Space
 * @var $ich humhub\modules\user\models\User
 * @var $leitung bool
 * @var $an bool
 * @var $darfEinladen bool
 * @var $gaeste nexus\modules\gaeste\models\GastEintrag[]
 * @var $neu array|null
 * @var $meldung string|null
 * @var $fehler string|null
 * @var $dauer int
 */

use humhub\helpers\Html;
use nexus\modules\gaeste\services\Gaeste;
use nexus\modules\gaeste\services\Texte;

$url = fn(string $aktion) => $kreis->createUrl('/nexus-gaeste/kreis/' . $aktion);
$sichtbar = array_values(array_filter($gaeste, fn($g) => $leitung || (int)$g->eingeladen_von === (int)$ich->id));
$datum = fn(?string $d) => $d ? Yii::$app->formatter->asDate($d, 'medium') : '';
?>
<div class="panel panel-default nx-gs">
    <div class="panel-heading"><strong><i class="fa fa-user-plus"></i> <?= Html::encode(Texte::t('titel')) ?></strong></div>
    <div class="panel-body">
        <?php if ($meldung) : ?><div class="alert alert-success"><?= Html::encode($meldung) ?></div><?php endif; ?>
        <?php if ($fehler) : ?><div class="alert alert-danger"><?= Html::encode($fehler) ?></div><?php endif; ?>

        <?php if ($neu) : ?>
            <div class="nx-gs-kasten nx-gs-neu">
                <strong><?= Html::encode(Texte::t(!empty($neu['erneuert']) ? 'neu_erneuert' : 'neu_titel', ['{name}' => $neu['name']])) ?></strong>
                <div class="nx-gs-link">
                    <input id="nx-gs-neu-link" class="form-control" type="text" readonly value="<?= Html::encode($neu['link']) ?>" aria-label="<?= Html::encode(Texte::t('neu_titel', ['{name}' => $neu['name']])) ?>">
                    <button type="button" class="btn btn-primary" data-nx-gs-kopieren="nx-gs-neu-link" data-nx-gs-kopiert="<?= Html::encode(Texte::t('kopiert')) ?>"><?= Html::encode(Texte::t('kopieren')) ?></button>
                    <button type="button" class="btn btn-default" data-nx-gs-teilen="nx-gs-neu-link" hidden><?= Html::encode(Texte::t('teilen')) ?></button>
                </div>
                <div class="nx-gs-leise">🔑 <?= Html::encode(Texte::t('neu_hinweis', ['{name}' => $neu['name']])) ?></div>
            </div>
        <?php endif; ?>

        <p><?= Html::encode(Texte::t('erklaerung')) ?></p>
        <div class="nx-gs-regeln">
            <div>✅ <?= Html::encode(Texte::t('kann')) ?></div>
            <div>🚫 <?= Html::encode(Texte::t('kann_nicht')) ?></div>
        </div>
        <p class="nx-gs-leise"><?= Html::encode(Texte::t('verantwortung', ['{monate}' => $dauer])) ?></p>

        <?php if ($leitung) : ?>
            <div class="nx-gs-kasten">
                <strong><?= Html::encode(Texte::t('schalter_titel')) ?></strong>
                <?= Html::beginForm($url('schalten'), 'post', ['style' => 'margin:8px 0']) ?>
                    <input type="hidden" name="an" value="<?= $an ? '0' : '1' ?>">
                    <button type="submit" class="btn <?= $an ? 'btn-default' : 'btn-primary' ?>"><?= Html::encode(Texte::t($an ? 'schalter_aus' : 'schalter_an')) ?></button>
                <?= Html::endForm() ?>
                <div class="nx-gs-leise"><?= Html::encode(Texte::t($an ? 'schalter_aus_hinweis' : 'schalter_hinweis')) ?></div>
            </div>
        <?php elseif (!$an) : ?>
            <div class="alert alert-info"><?= Html::encode(Texte::t('aus_hinweis')) ?></div>
        <?php endif; ?>

        <?php if ($darfEinladen) : ?>
            <div class="nx-gs-kasten">
                <strong><?= Html::encode(Texte::t('einladen_titel')) ?></strong>
                <?= Html::beginForm($url('einladen'), 'post', ['style' => 'margin-top:8px']) ?>
                    <div class="mb-2">
                        <label class="form-label" for="nx-gs-name"><?= Html::encode(Texte::t('name')) ?></label>
                        <input id="nx-gs-name" class="form-control" type="text" name="name" required minlength="2" maxlength="60" autocomplete="off">
                        <div class="nx-gs-leise"><?= Html::encode(Texte::t('name_hinweis')) ?></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="nx-gs-email"><?= Html::encode(Texte::t('email')) ?></label>
                        <input id="nx-gs-email" class="form-control" type="email" name="email" maxlength="150" autocomplete="off">
                        <div class="nx-gs-leise"><?= Html::encode(Texte::t('email_hinweis')) ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary">🔑 <?= Html::encode(Texte::t('einladen_knopf')) ?></button>
                <?= Html::endForm() ?>
            </div>
        <?php endif; ?>

        <div class="nx-gs-kasten">
            <strong><?= Html::encode(Texte::t('liste_titel')) ?> (<?= count($sichtbar) ?>)</strong>
            <?php if (!$leitung) : ?><div class="nx-gs-leise"><?= Html::encode(Texte::t('liste_nur_eigene')) ?></div><?php endif; ?>
            <?php if ($sichtbar === []) : ?>
                <p class="nx-gs-leise" style="margin:8px 0 0"><?= Html::encode(Texte::t('liste_leer')) ?></p>
            <?php endif; ?>
            <div>
                <?php foreach ($sichtbar as $g) : ?>
                    <?php $u = $g->user; if ($u === null) { continue; } $status = $g->status(); ?>
                    <div class="nx-gs-gast">
                        <div>
                            <?= Html::img($u->getProfileImage()->getUrl(), ['alt' => '']) ?><strong><?= Html::encode($u->displayName) ?></strong>
                            <span class="nx-gs-marke <?= $status ?>"><?= Html::encode(Texte::t('st_' . $status)) ?></span><br>
                            <span class="nx-gs-leise">
                                <?= Html::encode(Texte::t('eingeladen_von', ['{name}' => $g->einlader?->displayName ?? '–'])) ?>
                                · <?= Html::encode(Texte::t('gueltig_bis', ['{datum}' => $datum($g->gueltig_bis)])) ?>
                                · <?= Html::encode($g->letzter_besuch ? Texte::t('zuletzt', ['{datum}' => $datum($g->letzter_besuch)]) : Texte::t('nie_da')) ?>
                            </span>
                        </div>
                        <?php if (Gaeste::darfVerwalten($g, $ich)) : ?>
                            <div class="nx-gs-knoepfe">
                                <?= Html::beginForm($url('link'), 'post', ['data-nx-gs-frage' => Texte::t('neuer_link_frage')]) ?>
                                    <input type="hidden" name="g" value="<?= (int)$g->id ?>">
                                    <button type="submit" class="btn btn-default btn-sm">🔑 <?= Html::encode(Texte::t('neuer_link')) ?></button>
                                <?= Html::endForm() ?>
                                <?= Html::beginForm($url('verlaengern'), 'post') ?>
                                    <input type="hidden" name="g" value="<?= (int)$g->id ?>">
                                    <button type="submit" class="btn btn-default btn-sm"><?= Html::encode(Texte::t($status === 'aktiv' ? 'verlaengern' : 'wieder_einladen')) ?></button>
                                <?= Html::endForm() ?>
                                <?php if ($status === 'aktiv') : ?>
                                    <?= Html::beginForm($url('ausladen'), 'post', ['data-nx-gs-frage' => Texte::t('ausladen_frage', ['{name}' => $u->displayName])]) ?>
                                        <input type="hidden" name="g" value="<?= (int)$g->id ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><?= Html::encode(Texte::t('ausladen')) ?></button>
                                    <?= Html::endForm() ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
