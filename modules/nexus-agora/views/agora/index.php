<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\comment\models\Comment;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\models\Uebertragung;
use nexus\modules\agora\services\Texte;
use nexus\modules\agora\services\Zeit;

/* @var $kreis Space */
/* @var $reiter string */
/* @var $antraege Antrag[] */
/* @var $anlegenGesperrt string|null */
/* @var $darfEinstellungen bool */

$knoepfe = '';
if ($anlegenGesperrt === null) {
    $knoepfe .= Html::a('＋ ' . Html::encode(Texte::t('neuer_antrag')), $kreis->createUrl('/nexus-agora/agora/formular'), ['class' => 'btn btn-primary']);
}
if ($darfEinstellungen) {
    $knoepfe .= Html::a('⚙ ' . Html::encode(Texte::t('einstellungen')), $kreis->createUrl('/nexus-agora/agora/einstellungen'), ['class' => 'btn btn-light']);
}
?>
<div class="panel panel-default nx-agora">
    <div class="panel-body">
        <?= $this->render('_kopf', ['kreis' => $kreis, 'titel' => Texte::t('agora'), 'knoepfe' => $knoepfe, 'mitHinweis' => true]) ?>
        <?php if ($anlegenGesperrt !== null) : ?><p class="nx-ag-klein"><?= Html::encode($anlegenGesperrt) ?></p><?php endif; ?>

        <nav class="nx-ag-reiter" aria-label="<?= Html::encode(Texte::t('agora')) ?>">
            <?php foreach (['aktiv', 'abgeschlossen', 'meine'] as $r) : ?>
                <?= Html::a(Html::encode(Texte::t('reiter_' . $r)), $kreis->createUrl('/nexus-agora/agora/index', ['reiter' => $r]), ['class' => $r === $reiter ? 'aktiv' : '', 'aria-current' => $r === $reiter ? 'page' : null]) ?>
            <?php endforeach; ?>
        </nav>

        <?php if ($antraege === []) : ?>
            <div class="nx-ag-leer"><?= Html::encode(Texte::t('leer_' . $reiter)) ?></div>
        <?php else : ?>
            <ul class="nx-ag-liste">
                <?php foreach ($antraege as $a) : ?>
                    <li>
                        <a class="nx-ag-eintrag" href="<?= Html::encode($a->getUrl()) ?>">
                            <?= $this->render('_status', ['status' => $a->status]) ?>
                            <?php if ($a->status === Antrag::DECIDED || $a->status === Antrag::ARCHIVED) : ?>
                                <span class="nx-ag-klein">· <?= Html::encode(Texte::ergebnis($a)) ?></span>
                            <?php endif; ?>
                            <h3><?= Html::encode($a->title) ?></h3>
                            <div class="nx-ag-meta">
                                <span><?= Html::encode(Texte::t('von', ['{name}' => $a->creatorName])) ?></span>
                                <?php if ($a->kategorieAnzeige() !== '') : ?><span><?= Html::encode($a->kategorieAnzeige()) ?></span><?php endif; ?>
                                <?php if ($a->status === Antrag::VOTING) : ?>
                                    <span>🗳️ <?= Html::encode(Texte::t('endet_in', ['{rest}' => Zeit::rest($a->votingEndsAt)])) ?></span>
                                    <?php if ($a->istStimmberechtigt((int)Yii::$app->user->id)) : ?>
                                        <?php if (Stimme::find()->where(['proposalId' => $a->id, 'voterId' => Yii::$app->user->id])->exists()) : ?>
                                            <span><?= Html::encode(Texte::t('liste_abgestimmt')) ?></span>
                                        <?php elseif (Uebertragung::aktiveVon((int)$a->id, (int)Yii::$app->user->id) !== null) : ?>
                                            <span><?= Html::encode(Texte::t('liste_delegiert')) ?></span>
                                        <?php else : ?>
                                            <span class="nx-ag-fehlt"><?= Html::encode(Texte::t('liste_fehlt')) ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($a->status !== Antrag::DRAFT) : ?>
                                    <span><?= Html::encode(Texte::t('liste_beitraege', ['{n}' => (int)Comment::find()->where(['content_id' => $a->content->id])->count()])) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
