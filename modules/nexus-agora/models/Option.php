<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $uid
 * @property int $proposalId
 * @property int $position
 * @property string $label
 * @property string $status ACTIVE | WITHDRAWN
 */
class Option extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_agora_option';
    }
}
