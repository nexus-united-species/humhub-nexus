<?php

namespace nexus\modules\projekte\services;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\projekte\models\Datei;
use nexus\modules\projekte\models\Karte;
use nexus\modules\projekte\models\Projekt;
use nexus\modules\projekte\Module;

/**
 * Wer darf was -- an einer Stelle, damit Ansicht und Steuerung dasselbe pruefen.
 */
class Rechte
{
    public static function istKreisAdmin(Space $kreis, ?User $mensch): bool
    {
        return $mensch !== null && ($mensch->isSystemAdmin() || $kreis->isAdmin($mensch->id));
    }

    public static function istMitglied(Space $kreis, ?User $mensch): bool
    {
        return $mensch !== null && !self::istGast($mensch) && ($kreis->isMember($mensch->id) || $mensch->isSystemAdmin());
    }

    /** Gast (Modul nexus-gaeste): darf lesen, antworten und mithelfen -- nicht abstimmen, nichts uebernehmen oder leiten */
    public static function istGast(?User $mensch): bool
    {
        return $mensch !== null && class_exists(\nexus\modules\gaeste\Gast::class) && \nexus\modules\gaeste\Gast::ist((int)$mensch->id);
    }

    /** Mitgestalter ODER Gast des Kreises */
    public static function istImKreis(Space $kreis, ?User $mensch): bool
    {
        return $mensch !== null && ($kreis->isMember($mensch->id) || $mensch->isSystemAdmin());
    }

    /** "Ich helfe mit": sich selbst als Mithelfende eintragen (auch Gaeste) -- nur bei Aufgaben, nicht bei Abstimmungs-Kacheln */
    public static function darfMithelfen(Karte $karte, ?User $mensch): bool
    {
        return $mensch !== null && $karte->projekt->status === 'aktiv' && $karte->spalte !== 'fertig'
            && !$karte->istVorschlag() && !$karte->istAuswahl() && (int)$karte->verantwortlich_id !== (int)$mensch->id
            && !$karte->istHelfer((int)$mensch->id) && self::istImKreis($karte->projekt->kreis, $mensch);
    }

    public static function darfProjektAnlegen(Space $kreis, ?User $mensch): bool
    {
        $modul = Module::instanz();
        if ($modul !== null && $modul->projektAnlegen === 'mitglieder') {
            return self::istMitglied($kreis, $mensch);
        }
        return self::istKreisAdmin($kreis, $mensch);
    }

    /** Projektleitung und Kreis-Admins: Projekt aendern, Kacheln anlegen, zuweisen, verschieben, loeschen */
    public static function darfLeiten(Projekt $projekt, ?User $mensch): bool
    {
        return $mensch !== null && ($projekt->istLeitung((int)$mensch->id) || self::istKreisAdmin($projekt->kreis, $mensch));
    }

    /** Verantwortliche duerfen ihre Kachel bearbeiten und verschieben -- nur "Fertig" setzt die Leitung */
    public static function darfKarteBearbeiten(Karte $karte, ?User $mensch): bool
    {
        return $mensch !== null && !$karte->projekt->istStillgelegt()
            && ((int)$karte->verantwortlich_id === (int)$mensch->id || self::darfLeiten($karte->projekt, $mensch));
    }

    public static function darfVerschieben(Karte $karte, string $ziel, ?User $mensch): bool
    {
        if ($karte->projekt->istStillgelegt()) {
            return false;
        }
        // Vorschlag und Bild-Auswahl werden nicht einfach "fertig" geschoben, sondern entschieden
        // (Ergebnis wird festgehalten)
        if (($karte->istVorschlag() || $karte->istAuswahl()) && $ziel === 'fertig') {
            return false;
        }
        if (self::darfLeiten($karte->projekt, $mensch)) {
            return true;
        }
        return $ziel !== 'fertig' && $karte->spalte !== 'fertig' && self::darfKarteBearbeiten($karte, $mensch);
    }

    /** Teilschritte abhaken: wer an der Kachel beteiligt ist */
    public static function darfAbhaken(Karte $karte, ?User $mensch): bool
    {
        return $mensch !== null && !$karte->projekt->istStillgelegt()
            && (self::darfKarteBearbeiten($karte, $mensch) || $karte->istHelfer((int)$mensch->id));
    }

    /**
     * Eine hochgeladene Datei einer Kachel loeschen: wer sie hochgeladen hat sowie Verantwortliche und Leitung
     * (Rueckmeldung eines Mitgestalters, 26.10.2026). Bei Vorschlaegen nur, solange nicht abgestimmt wird (30.10.2026: falsche
     * Datei hochgeladen) -- waehrend der Abstimmung und danach gehoeren die Fassungen zur Entscheidung; dann hilft nur eine
     * neue Fassung. Nicht bei der Bild-Auswahl (eigene Entwuerfe) und nicht bei fertigen Kacheln.
     */
    public static function darfDateiLoeschen(Karte $karte, Datei $datei, ?User $mensch): bool
    {
        return $mensch !== null && !$karte->projekt->istStillgelegt() && !$karte->istAuswahl() && $karte->spalte !== 'fertig'
            && !($karte->istVorschlag() && $karte->spalte === 'abstimmung')
            && ((int)$datei->created_by === (int)$mensch->id || self::darfKarteBearbeiten($karte, $mensch));
    }

    public static function darfUebernehmen(Karte $karte, ?User $mensch): bool
    {
        return $karte->verantwortlich_id === null && $karte->spalte !== 'fertig' && $karte->projekt->status === 'aktiv'
            && self::istMitglied($karte->projekt->kreis, $mensch);
    }

    public static function darfAbstimmen(Karte $karte, ?User $mensch): bool
    {
        return $karte->spalte === 'abstimmung' && !$karte->projekt->istStillgelegt() && self::istMitglied($karte->projekt->kreis, $mensch);
    }

    /** Auf eine Rueckmeldung antworten: jedes Kreismitglied, in jeder Spalte (auch spaeter, in frueheren Runden) */
    public static function darfAntworten(Karte $karte, ?User $mensch): bool
    {
        return !$karte->projekt->istStillgelegt() && self::istImKreis($karte->projekt->kreis, $mensch);
    }

    /** Vorschlaege bringt jedes Kreismitglied ein -- es wird damit verantwortlich fuer den eigenen Vorschlag */
    public static function darfVorschlagen(Projekt $projekt, ?User $mensch): bool
    {
        return $projekt->status === 'aktiv' && self::istMitglied($projekt->kreis, $mensch);
    }

    /** Bearbeiten (auch neue Fassung) bis zur Entscheidung: wer ihn eingebracht hat und die Leitung */
    public static function darfVorschlagBearbeiten(Karte $karte, ?User $mensch): bool
    {
        return $karte->istVorschlag() && $karte->spalte !== 'fertig' && self::darfKarteBearbeiten($karte, $mensch);
    }

    /** Runde auswerten und Ergebnis festhalten, Weitergabe und Umsetzung vermerken: die Leitung */
    public static function darfEntscheiden(Karte $karte, ?User $mensch): bool
    {
        return $karte->istVorschlag() && !$karte->projekt->istStillgelegt() && self::darfLeiten($karte->projekt, $mensch);
    }

    /** Bild-Auswahl: Entwuerfe einstellen darf jedes Kreismitglied, solange gesammelt wird */
    public static function darfEntwurfEinstellen(Karte $karte, ?User $mensch): bool
    {
        return $karte->istAuswahl() && in_array($karte->spalte, ['offen', 'arbeit'], true)
            && $karte->projekt->status === 'aktiv' && self::istMitglied($karte->projekt->kreis, $mensch);
    }

    /** Eigenen Entwurf zuruecknehmen (die Leitung jeden) -- nur waehrend gesammelt wird */
    public static function darfEntwurfLoeschen(Karte $karte, ?int $vonId, ?User $mensch): bool
    {
        return $mensch !== null && !$karte->projekt->istStillgelegt() && $karte->istAuswahl() && in_array($karte->spalte, ['offen', 'arbeit'], true)
            && ((int)$vonId === (int)$mensch->id || self::darfLeiten($karte->projekt, $mensch));
    }

    /** Ergebnis der Bild-Auswahl festhalten oder zurueck ins Sammeln: die Leitung */
    public static function darfAuswahlEntscheiden(Karte $karte, ?User $mensch): bool
    {
        return $karte->istAuswahl() && $karte->spalte === 'abstimmung' && !$karte->projekt->istStillgelegt() && self::darfLeiten($karte->projekt, $mensch);
    }

    public static function darfZurueckziehen(Karte $karte, ?User $mensch): bool
    {
        return $karte->istVorschlag() && $karte->spalte !== 'fertig' && self::darfKarteBearbeiten($karte, $mensch);
    }
}
