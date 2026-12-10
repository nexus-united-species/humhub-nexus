<?php

namespace nexus\modules\marktplatz\models;

use yii\db\ActiveRecord;

/**
 * Suchauftrag: "Benachrichtige mich, wenn eine neue Anzeige passt." Leere Felder = egal.
 * Mit Ort: nur Anzeigen im Umkreis -- und Anzeigen, die online/per Versand gehen.
 *
 * @property int $id
 * @property int $user_id
 * @property string $art
 * @property int|null $kategorie_id
 * @property int|null $waehrung_id
 * @property string $wort
 * @property string $ort
 * @property string|null $lat
 * @property string|null $lng
 * @property int $km
 * @property string $erstellt_am
 * @property int $gemeldet_n
 */
class Abo extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_markt_abo';
    }

    public function hatOrt(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }
}
