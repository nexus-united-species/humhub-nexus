<?php

namespace nexus\modules\gaeste\models;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property int $space_id
 * @property int|null $eingeladen_von
 * @property string $schluessel_hash
 * @property string $gueltig_bis
 * @property string|null $widerrufen_am
 * @property int|null $widerrufen_von
 * @property string|null $charta_am
 * @property string|null $letzter_besuch
 * @property string|null $aufgestiegen_am
 * @property string $created_at
 *
 * @property-read User $user
 * @property-read Space $kreis
 * @property-read User|null $einlader
 */
class GastEintrag extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_gast';
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getKreis()
    {
        return $this->hasOne(Space::class, ['id' => 'space_id']);
    }

    public function getEinlader()
    {
        return $this->hasOne(User::class, ['id' => 'eingeladen_von']);
    }

    /** Noch Gast (nicht aufgestiegen) */
    public function istGast(): bool
    {
        return $this->aufgestiegen_am === null;
    }

    /** Darf hinein: nicht widerrufen, nicht abgelaufen, nicht aufgestiegen */
    public function istGueltig(): bool
    {
        return $this->istGast() && $this->widerrufen_am === null && $this->gueltig_bis > date('Y-m-d H:i:s');
    }

    public function status(): string
    {
        if (!$this->istGast()) {
            return 'aufgestiegen';
        }
        if ($this->widerrufen_am !== null) {
            return 'ausgeladen';
        }
        return $this->gueltig_bis > date('Y-m-d H:i:s') ? 'aktiv' : 'abgelaufen';
    }
}
