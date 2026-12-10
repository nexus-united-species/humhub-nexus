<?php

namespace nexus\modules\projekte\models;

use humhub\components\ActiveRecord;
use humhub\modules\user\models\User;

/**
 * Eine Aufgabe eines Teams: regelmaessig ("Vorstellungen beantworten") oder einmalig, mit zustaendiger Person
 * und Vertretung. Die Mitgestalter tragen sich selbst ein.
 *
 * @property int $id
 * @property int $team_id
 * @property string $titel
 * @property string $art          regelmaessig | einmalig
 * @property string|null $aufwand z. B. "ca. 1 Std./Woche"
 * @property int|null $zustaendig_id
 * @property int|null $vertretung_id
 * @property int $erledigt        nur fuer einmalige Aufgaben
 * @property int $sortierung
 * @property string|null $beschreibung  ein Satz: was genau zu tun ist
 * @property string|null $faehigkeit    welche Faehigkeit gebraucht wird
 * @property string|null $archetypen    passende Archetypen, kommagetrennt (siehe services/Archetypen.php)
 *
 * @property-read User|null $zustaendig
 * @property-read User|null $vertretung
 */
class TeamAufgabe extends ActiveRecord
{
    public const ARTEN = ['regelmaessig', 'einmalig'];
    public const MAX = 30;

    public static function tableName()
    {
        return 'nexus_team_aufgabe';
    }

    /** @return string[] gueltige Archetyp-Schluessel dieser Aufgabe */
    public function archetypenListe(): array
    {
        return array_values(array_intersect(array_map('trim', explode(',', (string)$this->archetypen)), array_keys(\nexus\modules\projekte\services\Archetypen::ALLE)));
    }

    public function istOffen(): bool
    {
        return $this->zustaendig_id === null && !$this->erledigt;
    }

    public function getZustaendig()
    {
        return $this->hasOne(User::class, ['id' => 'zustaendig_id']);
    }

    public function getVertretung()
    {
        return $this->hasOne(User::class, ['id' => 'vertretung_id']);
    }
}
