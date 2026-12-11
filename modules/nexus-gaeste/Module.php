<?php

namespace nexus\modules\gaeste;

use humhub\modules\space\models\Space;
use nexus\modules\gaeste\services\Texte;
use Yii;

/**
 * Gastzugang fuer Kreise (Vorschlag aus der Community, 11.12.2026). Ein Gast ist technisch ein eigenes Konto ohne
 * Passwort und ohne Authentik: Er kommt ueber seinen persoenlichen Link (den "Schluessel") hinein und nur in seinen Kreis.
 * Werte in common.php unter 'modules' => ['nexus-gaeste' => [...]] ueberschreibbar.
 */
class Module extends \humhub\components\Module
{
    /** Wie lange ein Schluessel gilt, bevor er verlaengert werden muss (Josh, 11.12.2026: 6 Monate) */
    public int $dauerMonate = 6;

    /** Hoechstens so viele aktive Gaeste je Kreis (Schutz vor Missbrauch) */
    public int $maxJeKreis = 50;

    /** Charta-Kurzfassung je Sprache; fehlt eine Sprache, gilt 'de' */
    public array $chartaLinks = ['de' => 'https://www.nexus-terminal.org/wissen/NEXUS_Charta_Kurzfassung.pdf',
        'es' => 'https://www.nexus-terminal.org/docs_es/NEXUS_Carta_Familia_Humana_Resumen_ES.pdf'];

    /** Registrierung (Authentik) fuer den Aufstieg; leer = Wert aus nexus-mitgliedsanfrage */
    public string $registrierenUrl = '';

    public static function instanz(): ?self
    {
        $m = Yii::$app->getModule('nexus-gaeste');
        return $m instanceof self ? $m : null;
    }

    /** Die Kreisleitung schaltet Gaeste fuer ihren Kreis ein (Vorgabe: aus) */
    public static function istAn(Space $kreis): bool
    {
        $m = self::instanz();
        return $m !== null && (bool)$m->settings->contentContainer($kreis)->get('an', false);
    }

    public static function schalten(Space $kreis, bool $an): void
    {
        self::instanz()?->settings->contentContainer($kreis)->set('an', $an ? 1 : 0);
    }

    public function chartaLink(): string
    {
        return $this->chartaLinks[Texte::sprache()] ?? $this->chartaLinks['de'] ?? '';
    }

    public function registrierenLink(): string
    {
        if ($this->registrierenUrl !== '') {
            return $this->registrierenUrl;
        }
        $anfrage = Yii::$app->getModule('nexus-mitgliedsanfrage');
        return (string)($anfrage->registrierenUrl ?? '');
    }

    public function getName()
    {
        return 'N.E.X.U.S. Gäste';
    }

    public function getDescription()
    {
        return Texte::t('modul_beschreibung');
    }
}
