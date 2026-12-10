<?php

namespace nexus\modules\agora\models;

use humhub\modules\user\models\User;
use yii\db\ActiveRecord;

/**
 * Historie (OneApp: proposal_audit_log) -- NUR ANHAENGEN, NIE AENDERN.
 *
 * @property int $id
 * @property int $proposalId
 * @property int $cellId
 * @property string $eventType
 * @property int|null $actorId
 * @property string|null $actorName
 * @property string $timestamp
 * @property string|null $payload
 */
class Historie extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_agora_audit_log';
    }

    public static function schreibe(Antrag $antrag, string $ereignis, ?User $wer, array $daten = [], ?string $name = null): void
    {
        $h = new self([
            'proposalId' => $antrag->id,
            'cellId' => $antrag->cellId,
            'eventType' => $ereignis,
            'actorId' => $wer?->id,
            'actorName' => $wer !== null ? $wer->displayName : $name,
            'timestamp' => gmdate('Y-m-d H:i:s'),
            'payload' => $daten === [] ? null : json_encode($daten, JSON_UNESCAPED_UNICODE),
        ]);
        $h->insert(false);
    }

    public function beforeSave($insert)
    {
        // Unveraenderlich: nur neue Eintraege
        return $insert && parent::beforeSave($insert);
    }

    public function beforeDelete()
    {
        return false;
    }

    public function daten(): array
    {
        $d = $this->payload === null ? [] : json_decode($this->payload, true);
        return is_array($d) ? $d : [];
    }
}
