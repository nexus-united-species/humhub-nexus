<?php

use humhub\helpers\Html;
use nexus\modules\ideen\services\Texte;

/* @var nexus\modules\ideen\models\Idee $idee */
/* @var array{k: int, g: int} $z */

$verfasser = $idee->verfasser();
$bild = $idee->bild();
$text = (string)$idee->text;
$auszug = mb_strlen($text) > 180 ? rtrim(mb_substr($text, 0, 180)) . ' …' : $text;
?>
<a class="nx-id-zettel nx-id-farbe-<?= Html::encode($idee->farbe) ?>" href="<?= Html::encode($idee->getUrl()) ?>">
    <?php if ($bild !== null) : ?>
        <img class="nx-id-zettel-bild" src="<?= Html::encode($bild->getUrl()) ?>" alt="" loading="lazy">
    <?php endif; ?>
    <span class="nx-id-zettel-titel"><?= Html::encode($idee->titel) ?></span>
    <?php if ($auszug !== '') : ?>
        <span class="nx-id-zettel-text"><?= Html::encode($auszug) ?></span>
    <?php endif; ?>
    <span class="nx-id-zettel-fuss">
        <span class="nx-id-zettel-von"><?= Html::encode($verfasser ? $verfasser->displayName : '?') ?> · <?= Yii::$app->formatter->asRelativeTime($idee->created_at) ?></span>
        <span class="nx-id-zettel-zahlen">
            <?php if ($idee->projekt_karte_id !== null) : ?><span title="<?= Html::encode(Texte::t('auf_tafel')) ?>">🧩</span><?php endif; ?>
            <span title="<?= Html::encode(Texte::t('gefaellt')) ?>">👍 <?= (int)$z['g'] ?></span>
            <span title="<?= Html::encode(Texte::t('kommentare')) ?>">💬 <?= (int)$z['k'] ?></span>
        </span>
    </span>
</a>
