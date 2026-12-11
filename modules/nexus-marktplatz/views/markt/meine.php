<?php

/**
 * @var $eigene nexus\modules\marktplatz\models\Anzeige[]
 * @var $gemerkte nexus\modules\marktplatz\models\Anzeige[]
 * @var $gemerkt int[]
 * @var $abos nexus\modules\marktplatz\models\Abo[]
 * @var $meldung array|null
 */

use humhub\helpers\Html;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\services\Abos;
use nexus\modules\marktplatz\services\Darstellung;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

$this->title = Texte::t('reiter_meine') . ' – ' . Texte::t('titel');
$csrf = Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken);
?>
<div class="container nx-mk">
    <?= $this->render('_kopf', ['aktiv' => 'meine']) ?>
    <?= Darstellung::meldung($meldung) ?>

    <h2><?= Html::encode(Texte::t('meine_anzeigen')) ?></h2>
    <?php if ($eigene === []) : ?>
        <p class="nx-mk-leise"><?= Html::encode(Texte::t('meine_leer')) ?></p>
    <?php else : ?>
        <div class="nx-mk-meine-liste">
            <?php foreach ($eigene as $a) : ?>
                <div class="nx-mk-meine-zeile">
                    <?= $this->render('_karte', ['a' => $a]) ?>
                    <div class="nx-mk-meine-aktionen">
                        <?= Darstellung::sichtMarke($a) ?>
                        <span class="nx-mk-leise"><?= Html::encode(Texte::t('laeuft_bis')) ?>: <?= Html::encode(Texte::datum($a->bis)) ?></span>
                        <?php if (!$a->ausgeblendet) : ?>
                            <a class="btn btn-sm btn-default" href="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/formular', 'id' => $a->id])) ?>">✏️ <?= Html::encode(Texte::t('bearbeiten')) ?></a>
                            <form method="post" action="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/stand', 'id' => $a->id])) ?>" class="nx-mk-inline">
                                <?= $csrf ?><input type="hidden" name="zurueck" value="meine">
                                <select name="stand" class="form-control input-sm nx-mk-schmal" aria-label="<?= Html::encode(Texte::t('stand')) ?>" data-nx-mk-sofort>
                                    <?php foreach (Anzeige::STAENDE as $s) : ?>
                                        <option value="<?= $s ?>" <?= $a->stand === $s ? 'selected' : '' ?>><?= Html::encode(Texte::t('stand_' . $s)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                            <form method="post" action="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/verlaengern', 'id' => $a->id])) ?>" class="nx-mk-inline">
                                <?= $csrf ?><button type="submit" class="btn btn-sm btn-default">⏳ <?= Html::encode(sprintf(Texte::t('verlaengern_um'), \nexus\modules\marktplatz\Module::LAUFZEIT_TAGE)) ?></button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/loeschen', 'id' => $a->id])) ?>" class="nx-mk-inline" data-nx-mk-frage="<?= Html::encode(Texte::t('loeschen_frage')) ?>">
                            <?= $csrf ?><button type="submit" class="btn btn-sm btn-danger">🗑 <?= Html::encode(Texte::t('loeschen')) ?></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 id="suchauftraege">🔔 <?= Html::encode(Texte::t('abo_titel')) ?></h2>
    <p class="nx-mk-leise"><?= Html::encode(Texte::t('abo_erklaerung')) ?></p>
    <?php if ($abos === []) : ?>
        <p class="nx-mk-leise"><?= Html::encode(Texte::t('abo_leer')) ?></p>
    <?php else : ?>
        <ul class="nx-mk-verw-liste">
            <?php foreach ($abos as $abo) : ?>
                <li>
                    <?= Html::encode(Abos::beschreibung($abo)) ?>
                    <form method="post" action="<?= Html::encode(Url::to(['/nexus-marktplatz/markt/abo-loeschen', 'id' => $abo->id])) ?>" class="nx-mk-inline">
                        <?= $csrf ?><button type="submit" class="btn btn-sm btn-default">✕ <?= Html::encode(Texte::t('abo_loeschen')) ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>★ <?= Html::encode(Texte::t('merkliste')) ?></h2>
    <?php if ($gemerkte === []) : ?>
        <p class="nx-mk-leise"><?= Html::encode(Texte::t('merkliste_leer')) ?></p>
    <?php else : ?>
        <div class="nx-mk-raster">
            <?php foreach ($gemerkte as $a) : ?>
                <?= $this->render('_karte', ['a' => $a, 'gemerkt' => true]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
