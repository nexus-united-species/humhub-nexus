<?php

namespace nexus\modules\marktplatz\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $anzeige_id
 * @property int $user_id
 * @property string $grund
 * @property string $erstellt_am
 * @property int|null $erledigt_von
 * @property string|null $erledigt_am
 */
class Meldung extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_markt_meldung';
    }

    public function getAnzeige()
    {
        return $this->hasOne(Anzeige::class, ['id' => 'anzeige_id']);
    }
}
