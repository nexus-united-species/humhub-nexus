<?php

namespace nexus\modules\marktplatz\services;

use humhub\modules\user\models\User;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\Module;

/**
 * Wer darf was:
 * - Anzeigen aufgeben: jeder angemeldete Mensch.
 * - Eigene Anzeige bearbeiten, Stand aendern, verlaengern, loeschen: nur wer sie aufgegeben hat.
 * - Moderieren (ausblenden, loeschen, Meldungen): Systemadmins, wer "Alle Inhalte verwalten" darf (Community-Team)
 *   und die Admins des Marktplatz-Kreises.
 * - Kategorien und Waehrungen pflegen: Systemadmins und Admins des Marktplatz-Kreises.
 */
class Rechte
{
    public static function istKreisAdmin(?User $u): bool
    {
        $kreis = Module::instanz()?->marktKreis();
        return $u !== null && $kreis !== null && $kreis->isAdmin($u);
    }

    public static function istAdmin(?User $u): bool
    {
        return $u !== null && ($u->isSystemAdmin() || self::istKreisAdmin($u));
    }

    public static function istModerator(?User $u): bool
    {
        return $u !== null && (self::istAdmin($u) || $u->canManageAllContent());
    }

    public static function istEigene(Anzeige $a, ?User $u): bool
    {
        return $u !== null && (int)$a->user_id === (int)$u->id;
    }

    public static function darfSehen(Anzeige $a, ?User $u): bool
    {
        return $u !== null && (!$a->ausgeblendet || self::istEigene($a, $u) || self::istModerator($u));
    }

    public static function darfBearbeiten(Anzeige $a, ?User $u): bool
    {
        return self::istEigene($a, $u) && !$a->ausgeblendet;
    }

    public static function darfLoeschen(Anzeige $a, ?User $u): bool
    {
        return self::istEigene($a, $u) || self::istModerator($u);
    }
}
