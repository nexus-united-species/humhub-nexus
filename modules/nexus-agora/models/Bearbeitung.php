<?php

namespace nexus\modules\agora\models;

use yii\db\ActiveRecord;

/**
 * Bearbeitungsverlauf (OneApp: proposal_edit).
 *
 * @property int $id
 * @property int $proposalId
 * @property int|null $editorId
 * @property string $oldTitle
 * @property string $newTitle
 * @property string $oldDescription
 * @property string $newDescription
 * @property string|null $editReason
 * @property int $versionBefore
 * @property int $versionAfter
 * @property string $editedAt
 */
class Bearbeitung extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_agora_edit';
    }
}
