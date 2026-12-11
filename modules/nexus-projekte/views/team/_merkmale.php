<?php

/**
 * Merkmale einer Team-Aufgabe als kleine Chips: Zeit, Faehigkeit, passende Archetypen (Mitgestalten, Teamseite, Startseite).
 *
 * @var $aufgabe nexus\modules\projekte\models\TeamAufgabe
 */

use humhub\helpers\Html;
use nexus\modules\projekte\services\Archetypen;
use nexus\modules\projekte\services\Texte;
use nexus\modules\projekte\services\Uebersetzen;
?>
<span class="nx-mg-chips">
    <?php if ($aufgabe->aufwand) : ?><span class="nx-mg-chip" title="<?= Html::encode(Texte::t('team_aufwand')) ?>">⏱ <?= Html::encode(Uebersetzen::aufgabe($aufgabe, 'aufwand')) ?></span><?php endif; ?>
    <span class="nx-mg-chip"><?= Html::encode(Texte::t('team_art_' . $aufgabe->art)) ?></span>
    <?php if ($aufgabe->faehigkeit) : ?><span class="nx-mg-chip" title="<?= Html::encode(Texte::t('mg_faehigkeit')) ?>">🔧 <?= Html::encode(Uebersetzen::aufgabe($aufgabe, 'faehigkeit')) ?></span><?php endif; ?>
    <?php foreach ($aufgabe->archetypenListe() as $typ) : ?>
        <span class="nx-mg-chip nx-mg-typ" title="<?= Html::encode(Archetypen::satz($typ)) ?>"><?= Html::encode(Archetypen::etikett($typ)) ?></span>
    <?php endforeach; ?>
</span>
