<?php

namespace nexus\modules\marktplatz\models;

use yii\db\ActiveRecord;

/**
 * @property int $user_id
 * @property int $anzeige_id
 * @property string $erstellt_am
 */
class Merk extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_markt_merk';
    }
}
