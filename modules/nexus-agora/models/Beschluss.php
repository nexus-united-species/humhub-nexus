<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * Beschlussprotokoll (OneApp: decision_record) -- wird genau EINMAL geschrieben (eindeutiger Schluessel proposalId).
 *
 * @property int $id
 * @property int $proposalId
 * @property int $cellId
 * @property string $result
 * @property string|null $resultReason
 * @property int $yesVotes
 * @property int $noVotes
 * @property int $abstainVotes
 * @property string $participation
 * @property int $eligibleVotersCount
 * @property string $decidedAt
 * @property string|null $optionResults
 * @property string|null $tieOptionIds
 * @property string $countedVotes
 * @property string|null $previousHash
 * @property string $hash
 */
class Beschluss extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_agora_decision_record';
    }

    public function beforeSave($insert)
    {
        return $insert && parent::beforeSave($insert);
    }

    public function beforeDelete()
    {
        return false;
    }

    public function gezaehlt(): array
    {
        $d = json_decode($this->countedVotes, true);
        return is_array($d) ? $d : [];
    }
}
