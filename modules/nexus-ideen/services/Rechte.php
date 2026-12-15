<?php

namespace nexus\modules\ideen\services;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\ideen\models\Idee;

/**
 * Wer darf was auf der Ideenwand -- an einer Stelle, damit Ansicht und Steuerung dasselbe pruefen.
 *
 * - Sehen und Zettel aufhaengen: alle im Kreis (Mitgestalter und Gaeste) und Systemadmins.
 * - Eigenen Zettel aendern/loeschen: wer ihn aufgehaengt hat.
 * - Ordnen (Gruppen, verschieben, zusammenlegen, Projekt daraus, fremde Zettel loeschen): die Kreisleitung =
 *   Besitz, Admins, Moderatoren des Kreises und Systemadmins.
 */
class Rechte
{
    public static function istImKreis(Space $kreis, ?User $mensch): bool
    {
        return $mensch !== null && ($mensch->isSystemAdmin() || $kreis->isMember((int)$mensch->id));
    }

    public static function istLeitung(Space $kreis, ?User $mensch): bool
    {
        if ($mensch === null) {
            return false;
        }
        if ($mensch->isSystemAdmin() || $kreis->isAdmin((int)$mensch->id)) {
            return true;
        }
        $m = $kreis->getMembership((int)$mensch->id);
        return $m !== null && $m->group_id === Space::USERGROUP_MODERATOR && (int)$m->status === Membership::STATUS_MEMBER;
    }

    public static function darfAendern(Idee $idee, ?User $mensch): bool
    {
        return $mensch !== null && ((int)$idee->created_by === (int)$mensch->id || self::istLeitung($idee->kreis(), $mensch));
    }
}
