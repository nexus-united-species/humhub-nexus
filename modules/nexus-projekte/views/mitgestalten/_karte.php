<?php

/**
 * Eine offene Aufgabe als Karte.
 *
 * @var $aufgabe nexus\modules\projekte\models\TeamAufgabe
 * @var $team nexus\modules\projekte\models\Team
 * @var $meine nexus\modules\projekte\models\TeamMitglied|null
 * @var $ich humhub\modules\user\models\User
 */

use humhub\helpers\Html;
use nexus\modules\projekte\services\Mitgestalten;
use nexus\modules\projekte\services\Teams;
use nexus\modules\projekte\services\Texte;
use nexus\modules\projekte\services\Uebersetzen;

$kontakt = Mitgestalten::ansprechpartner($team);
$status = $meine?->status;
?>
<article class="nx-mg-karte" data-nx-mg-typen="<?= Html::encode((string)$aufgabe->archetypen) ?>">
    <h3><?= Html::encode(Uebersetzen::aufgabe($aufgabe, 'titel')) ?>
        <?php if (Teams::darfLeiten($team, $ich)) : ?>
            <a class="nx-mg-stift" href="<?= Html::encode($team->url('formular')) ?>" title="<?= Html::encode(Texte::t('mg_bearbeiten')) ?>" aria-label="<?= Html::encode(Texte::t('mg_bearbeiten') . ': ' . Uebersetzen::team($team, 'titel')) ?>">✏️</a>
        <?php endif; ?></h3>
    <?php if ($aufgabe->beschreibung) : ?><p><?= Html::encode(Uebersetzen::aufgabe($aufgabe, 'beschreibung')) ?></p><?php endif; ?>
    <?= $this->render('@nexus-projekte/views/team/_merkmale', ['aufgabe' => $aufgabe]) ?>
    <div class="nx-mg-fuss">
        <span class="nx-pj-leise">
            <?php if ($kontakt !== null) : ?>
                <?= Html::encode(Texte::t('mg_ansprechpartner')) ?>:
                <a href="<?= Html::encode($kontakt->getUrl()) ?>"><?= Html::img($kontakt->getProfileImage()->getUrl(), ['class' => 'nx-pj-avatar', 'alt' => '']) ?><?= Html::encode($kontakt->displayName) ?></a><br>
            <?php endif; ?>
            <a href="<?= Html::encode($team->url()) ?>"><?= Html::encode(Uebersetzen::team($team, 'titel')) ?></a> · <?= Html::encode($team->kreis->name) ?>
        </span>
        <?php if ($status === 'angefragt') : ?>
            <span class="nx-mg-marke">⏳ <?= Html::encode(Texte::t('mg_angefragt')) ?></span>
        <?php elseif ($status === 'dabei') : ?>
            <a class="nx-mg-marke" href="<?= Html::encode($team->url()) ?>">✓ <?= Html::encode(Texte::t('mg_im_team')) ?></a>
        <?php else : ?>
            <a class="btn btn-primary btn-sm" href="<?= Html::encode($team->url('ansicht', ['aufgabe' => $aufgabe->id]) . '#mitmachen') ?>">🙋 <?= Html::encode(Texte::t('team_helfe_mit')) ?></a>
        <?php endif; ?>
    </div>
    <?php if ($status === null && !$team->kreis->isMember($ich->id)) : ?>
        <p class="nx-pj-leise nx-mg-klein"><?= Html::encode(Texte::t('mg_erst_beitreten')) ?></p>
    <?php endif; ?>
</article>
