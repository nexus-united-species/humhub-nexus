<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * Stimmuebertragung (OneApp: delegation) -- gilt immer nur fuer EINEN Antrag.
 * In der Datenbank nur ACTIVE | REVOKED | SUPERSEDED; "verfallen" und "ungueltig" stehen nur in der Historie,
 * der Datensatz wird bei der Auszaehlung nicht veraendert.
 *
 * @property int $id
 * @property int $proposalId
 * @property int $cellId
 * @property int $delegatorId
 * @property int $delegateId
 * @property string $status
 * @property string $createdAt
 * @property string $updatedAt
 */
class Uebertragung extends ActiveRecord
{
    public const ACTIVE = 'ACTIVE';
    public const REVOKED = 'REVOKED';
    public const SUPERSEDED = 'SUPERSEDED';

    public static function tableName()
    {
        return 'nexus_agora_delegation';
    }

    public static function aktiveVon(int $proposalId, int $userId): ?self
    {
        return self::findOne(['proposalId' => $proposalId, 'delegatorId' => $userId, 'status' => self::ACTIVE]);
    }

    /** @return self[] */
    public static function aktiveAn(int $proposalId, int $userId): array
    {
        return self::find()->where(['proposalId' => $proposalId, 'delegateId' => $userId, 'status' => self::ACTIVE])->all();
    }
}
