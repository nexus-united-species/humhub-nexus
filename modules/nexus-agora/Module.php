<?php

namespace nexus\modules\agora;

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\space\models\Space;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\services\Texte;

/**
 * Agora (seit 10.12.2026): formelle Beschluesse eines Kreises nach den Regeln der N.E.X.U.S. OneApp
 * ("Liquid Democracy in den Gemeinschaften"). Antraege laufen Entwurf -> Diskussion -> Abstimmung (fest 7 Tage,
 * Quorum fest 50 %) -> Entschieden; jede Stimme ist innerhalb des Kreises sichtbar, die Historie ist unveraenderlich.
 *
 * Die REGELN stammen 1:1 aus der OneApp (Uebergabe "HumHub_Liquid_Democracy_Uebergabe.md") und duerfen nicht
 * eigenmaechtig geaendert werden -- nur die Technik ist HumHub-gemaess (zentraler Server statt Nostr, keine
 * Signaturen, Nachfrist 0). Statuswerte, Abstimmungsarten, Gruende und Ereignisarten sind bewusst englisch wie in
 * der OneApp, damit die Kreise spaeter ohne Bruch umziehen koennen.
 *
 * Abgrenzung: Die Abstimmungen auf den Projekt-Tafeln (nexus-projekte, Konsent) sind Arbeits-Zwischenbeschluesse;
 * die Agora ist fuer formelle Beschluesse einer Gemeinschaft.
 */
class Module extends ContentContainerModule
{
    /*
     * Einstellungen / settings: protected/config/common.php (alle optional)
     *   'modules' => ['nexus-agora' => ['keineStimme' => [29], 'kreisFuerAlle' => 4]]
     */

    /** @var int[] Konten, die nie stimmberechtigt sind (z. B. ein KI-Assistent, der im Kreis Mitglied ist) */
    public $keineStimme = [];

    /** @var int|null Kreis (Space-ID), in dem kreisuebergreifend abgestimmt wird -- fuer den Hinweis auf jeder Agora-Seite */
    public $kreisFuerAlle = null;

    public const ABSTIMMUNG_TAGE = 7;     // fest wie in der OneApp
    public const QUORUM = 0.5;            // fest wie in der OneApp
    public const NACHFRIST_STUNDEN = 0;   // OneApp 12 (wegen Netzverzoegerung) -- auf dem Server nicht noetig (Josh, 10.12.2026)

    public static function instanz(): ?self
    {
        $modul = \Yii::$app->getModule('nexus-agora');
        return $modul instanceof self ? $modul : null;
    }

    public function getName()
    {
        return 'N.E.X.U.S. Agora';
    }

    public function getDescription()
    {
        return 'Formal decisions of a space: proposals, discussion, transparent votes, decision record.';
    }

    public function getContentContainerTypes()
    {
        return [Space::class];
    }

    public function getContentContainerName(ContentContainerActiveRecord $container)
    {
        return Texte::t('agora');
    }

    public function getContentContainerDescription(ContentContainerActiveRecord $container)
    {
        return Texte::t('modul_beschreibung');
    }

    public function disableContentContainer(ContentContainerActiveRecord $container)
    {
        parent::disableContentContainer($container);
        foreach (Antrag::find()->where(['cellId' => $container->id])->all() as $antrag) {
            $antrag->hardDelete();
        }
    }

    public static function istAn(Space $kreis): bool
    {
        return $kreis->moduleManager->isEnabled('nexus-agora');
    }
}
