<?php

namespace nexus\modules\marktplatz\models;

use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * @property int $id
 * @property int $anzeige_id
 * @property string $datei
 * @property int $position
 */
class Bild extends ActiveRecord
{
    public static function tableName()
    {
        return 'nexus_markt_bild';
    }

    public function url(bool $klein = false): string
    {
        return Url::to(['/nexus-marktplatz/markt/bild', 'd' => $this->datei] + ($klein ? ['k' => 1] : []));
    }
}
