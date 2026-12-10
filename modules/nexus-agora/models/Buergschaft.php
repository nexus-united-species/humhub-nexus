<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * Buergschaft (OneApp: vouch) -- "Ich habe diesen Menschen persoenlich getroffen". Gilt fuer die PERSON, nicht je Kreis:
 * sie zaehlt in jedem Kreis, in dem der Buerge selbst Mitgestalter ist. Zurueckgezogene zaehlen nicht.
 *
 * @property int $id
 * @property int $voucherId
 * @property int $subjectId
 * @property string $createdAt
 * @property int $withdrawn
 * @property string|null $withdrawnAt
 */
class Buergschaft extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_agora_vouch';
    }
}
