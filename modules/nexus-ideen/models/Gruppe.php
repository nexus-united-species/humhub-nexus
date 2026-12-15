<?php

namespace nexus\modules\ideen\models;

use humhub\components\ActiveRecord;
use humhub\modules\space\models\Space;
use nexus\modules\ideen\services\Texte;

/**
 * Gruppe auf der Ideenwand eines Kreises (z. B. "Neu", "Wird besprochen"). Die vier Standardgruppen tragen einen
 * Schluessel und erscheinen in der Sprache der lesenden Person; benennt die Kreisleitung sie um, gilt ihr Name.
 *
 * @property int $id
 * @property int $kreis_id
 * @property string|null $schluessel
 * @property string|null $name
 * @property int $position
 * @property int $eingeklappt
 */
class Gruppe extends ActiveRecord
{
    public const STANDARD = ['neu', 'besprechen', 'umsetzen', 'geparkt'];
    public const MAX_JE_KREIS = 12;

    public static function tableName()
    {
        return 'nexus_idee_gruppe';
    }

    public function rules()
    {
        return [
            ['name', 'trim'],
            ['name', 'string', 'max' => 80],
        ];
    }

    public function anzeige(): string
    {
        if ($this->name !== null && $this->name !== '') {
            return $this->name;
        }
        return $this->schluessel !== null ? Texte::t('gruppe_' . $this->schluessel) : '?';
    }

    /**
     * Alle Gruppen des Kreises in Reihenfolge. Hat der Kreis noch keine, entstehen die vier Standardgruppen
     * ("Geparkt" eingeklappt).
     *
     * @return self[]
     */
    public static function fuer(Space $kreis): array
    {
        $gruppen = self::find()->where(['kreis_id' => $kreis->id])->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC])->all();
        if ($gruppen !== []) {
            return $gruppen;
        }
        foreach (self::STANDARD as $i => $schluessel) {
            $g = new self([
                'kreis_id' => $kreis->id,
                'schluessel' => $schluessel,
                'position' => ($i + 1) * 10,
                'eingeklappt' => $schluessel === 'geparkt' ? 1 : 0,
            ]);
            $g->save(false);
            $gruppen[] = $g;
        }
        return $gruppen;
    }

    /** Die erste Gruppe: dort landen neue Zettel */
    public static function erste(Space $kreis): self
    {
        return self::fuer($kreis)[0];
    }
}
