<?php

use humhub\helpers\Html;
use humhub\modules\comment\widgets\Comments;
use humhub\modules\content\widgets\ContentObjectLinks;
use humhub\modules\file\widgets\ShowFiles;
use nexus\modules\ideen\services\Texte;

/* @var humhub\modules\space\models\Space $kreis */
/* @var nexus\modules\ideen\models\Idee $idee */
/* @var nexus\modules\ideen\models\Gruppe[] $gruppen */
/* @var bool $leitung */
/* @var bool $darfAendern */
/* @var nexus\modules\ideen\models\Idee|null $ziel */
/* @var nexus\modules\ideen\models\Idee[] $zusammengelegte */
/* @var nexus\modules\ideen\models\Idee[] $andere */
/* @var object|null $karte */
/* @var array|null $projekte */
/* @var bool $uebersetzen */

$url = fn(string $aktion, array $p = []) => $kreis->createUrl('/nexus-ideen/wand/' . $aktion, ['id' => $idee->id] + $p);
$verfasser = $idee->verfasser();
?>
<div class="panel panel-default nx-id">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'zurueck' => Texte::t('zur_wand')]) ?>

        <?php if ($ziel !== null) : ?>
            <div class="nx-id-hinweis">
                🔗 <?= Html::encode(Texte::t('ist_zusammengelegt')) ?>
                <?= Html::a(Html::encode($ziel->titel), $ziel->getUrl()) ?>
                <?php if ($leitung) : ?>
                    <?= Html::beginForm($url('trennen'), 'post', ['class' => 'nx-id-inline']) ?>
                    <button type="submit" class="btn btn-sm btn-light"><?= Html::encode(Texte::t('trennen')) ?></button>
                    <?= Html::endForm() ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <article class="nx-id-gross nx-id-farbe-<?= Html::encode($idee->farbe) ?>">
            <h1 class="nx-id-gross-titel" data-nx-id-titel><?= Html::encode($idee->titel) ?></h1>
            <p class="nx-id-meta">
                <?= Html::encode(Texte::t('von', ['{name}' => $verfasser ? $verfasser->displayName : '?'])) ?>
                · <?= Yii::$app->formatter->asDatetime($idee->created_at, 'short') ?>
                <?php if ($idee->updated_at && strtotime($idee->updated_at) - strtotime($idee->created_at) > 60) : ?> · <?= Html::encode(Texte::t('geaendert')) ?><?php endif; ?>
            </p>
            <?php if ($idee->text) : ?>
                <div class="nx-id-gross-text" data-nx-id-text><?= Yii::$app->formatter->asNtext($idee->text) ?></div>
            <?php endif; ?>
            <?php if ($uebersetzen) : ?>
                <button type="button" class="btn btn-sm btn-light nx-id-tr" data-nx-id-tr="<?= Html::encode($url('uebersetzen')) ?>"
                        data-t-an="<?= Html::encode(Texte::t('tr_knopf')) ?>" data-t-aus="<?= Html::encode(Texte::t('tr_original')) ?>"
                        data-t-laeuft="<?= Html::encode(Texte::t('tr_laeuft')) ?>">🌐 <?= Html::encode(Texte::t('tr_knopf')) ?></button>
            <?php endif; ?>
            <div class="nx-id-dateien"><?= ShowFiles::widget(['object' => $idee]) ?></div>

            <?php if ($zusammengelegte !== []) : ?>
                <div class="nx-id-dazu">
                    <strong><?= Html::encode(Texte::t('dazu_gehoeren')) ?></strong>
                    <ul>
                        <?php foreach ($zusammengelegte as $z) : ?>
                            <li><?= Html::a(Html::encode($z->titel), $z->getUrl()) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($karte !== null) : ?>
                <p class="nx-id-karte">🧩 <?= Html::encode(Texte::t('auf_tafel')) ?>: <?= Html::a(Html::encode($karte->titel), $karte->url()) ?></p>
            <?php endif; ?>

            <?php if ($darfAendern) : ?>
                <div class="nx-id-knoepfe nx-id-knoepfe-klein">
                    <?= Html::a('✏️ ' . Html::encode(Texte::t('aendern')), $kreis->createUrl('/nexus-ideen/wand/formular', ['id' => $idee->id]), ['class' => 'btn btn-sm btn-light']) ?>
                    <?= Html::beginForm($url('loeschen'), 'post', ['class' => 'nx-id-inline', 'data-nx-id-frage' => Texte::t('f_loeschen')]) ?>
                    <button type="submit" class="btn btn-sm btn-light">🗑 <?= Html::encode(Texte::t('loeschen')) ?></button>
                    <?= Html::endForm() ?>
                </div>
            <?php endif; ?>
        </article>

        <?php if ($leitung && $ziel === null) : ?>
            <section class="nx-id-ordnen">
                <h2 class="nx-id-h2"><?= Html::encode(Texte::t('ordnen')) ?></h2>
                <?= Html::beginForm($url('verschieben'), 'post', ['class' => 'nx-id-zeile']) ?>
                <label for="nx-id-gruppe"><?= Html::encode(Texte::t('gruppe')) ?></label>
                <select id="nx-id-gruppe" name="gruppe" class="form-select form-select-sm" data-nx-id-sofort>
                    <?php foreach ($gruppen as $g) : ?>
                        <option value="<?= (int)$g->id ?>" <?= (int)$g->id === (int)$idee->gruppe_id ? 'selected' : '' ?>><?= Html::encode($g->anzeige()) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn btn-sm btn-light"><?= Html::encode(Texte::t('speichern')) ?></button></noscript>
                <?= Html::endForm() ?>

                <?php if ($andere !== []) : ?>
                    <?= Html::beginForm($url('zusammenlegen'), 'post', ['class' => 'nx-id-zeile', 'data-nx-id-frage' => Texte::t('f_zusammenlegen')]) ?>
                    <label for="nx-id-mit"><?= Html::encode(Texte::t('zusammenlegen_mit')) ?></label>
                    <select id="nx-id-mit" name="mit" class="form-select form-select-sm">
                        <?php foreach ($andere as $a) : ?>
                            <option value="<?= (int)$a->id ?>"><?= Html::encode(mb_strimwidth($a->titel, 0, 70, '…')) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-light"><?= Html::encode(Texte::t('zusammenlegen')) ?></button>
                    <?= Html::endForm() ?>
                    <p class="nx-id-klein"><?= Html::encode(Texte::t('zusammenlegen_hinweis')) ?></p>
                <?php endif; ?>

                <?php if ($projekte !== null) : ?>
                    <?php if ($projekte === []) : ?>
                        <p class="nx-id-klein">🧩 <?= Html::encode(Texte::t('kein_projekt')) ?></p>
                    <?php else : ?>
                        <?= Html::beginForm($url('projekt-anlegen'), 'post', ['class' => 'nx-id-zeile']) ?>
                        <label for="nx-id-projekt">🧩 <?= Html::encode(Texte::t('projekt_machen')) ?></label>
                        <select id="nx-id-projekt" name="projekt" class="form-select form-select-sm">
                            <?php foreach ($projekte as $p) : ?>
                                <option value="<?= (int)$p->id ?>"><?= Html::encode($p->titel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><?= Html::encode(Texte::t('projekt_knopf')) ?></button>
                        <?= Html::endForm() ?>
                        <p class="nx-id-klein"><?= Html::encode(Texte::t('projekt_hinweis')) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="nx-id-diskussion" data-content-key="<?= (int)$idee->content->id ?>">
            <h2 class="nx-id-h2"><?= Html::encode(Texte::t('diskussion')) ?></h2>
            <div class="wall-entry-controls social-controls">
                <?= ContentObjectLinks::widget(['object' => $idee, 'seperator' => ' &middot; ']) ?>
            </div>
            <?= Comments::widget(['content' => $idee->content, 'viewMode' => Comments::VIEW_MODE_FULL]) ?>
        </section>
    </div>
</div>
