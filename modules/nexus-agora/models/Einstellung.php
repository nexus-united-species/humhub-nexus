<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * Einstellungen je Kreis (OneApp: Gemeinschaftseinstellungen). Fehlt die Zeile, gilt die Vorgabe 0.
 *
 * @property int $space_id
 * @property int $proposalWaitDays
 * @property int $requiredVouches
 * @property string|null $updated_at
 * @property int|null $updated_by
 */
class Einstellung extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_agora_settings';
    }

    public static function fuer(int $spaceId): self
    {
        $e = self::findOne(['space_id' => $spaceId]);
        if ($e === null) {
            $e = new self(['space_id' => $spaceId, 'proposalWaitDays' => 0, 'requiredVouches' => 0]);
        }
        return $e;
    }

    public function rules()
    {
        return [
            ['proposalWaitDays', 'integer', 'min' => 0, 'max' => 365],
            ['requiredVouches', 'integer', 'min' => 0, 'max' => 3],
        ];
    }
}
