<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * Stimme (OneApp: vote) -- eine je Person und Antrag, die letzte zaehlt.
 *
 * @property int $id
 * @property int $proposalId
 * @property int $voterId
 * @property string $choice YES | NO | ABSTAIN
 * @property int|null $selectedOptionId
 * @property string|null $reasoning
 * @property string|null $vouchedBy
 * @property string $createdAt
 * @property string $updatedAt
 */
class Stimme extends ActiveRecord
{
    public const YES = 'YES';
    public const NO = 'NO';
    public const ABSTAIN = 'ABSTAIN';

    public static function tableName()
    {
        return 'nexus_agora_vote';
    }
}
