<?php

namespace nexus\modules\marktplatz\models;

use yii\db\ActiveRecord;

/**
 * @property int $anzeige_id
 * @property int $waehrung_id
 * @property string $preis
 */
class AnzeigeWaehrung extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_markt_anzeige_waehrung';
    }
}
