<?php

namespace nexus\modules\marktplatz\models;

use nexus\modules\marktplatz\services\Texte;
use yii\db\ActiveRecord;

/**
 * Kategorie einer Anzeige. Namen je Sprache als JSON; fehlt eine Sprache, gilt Deutsch.
 *
 * @property int $id
 * @property string $schluessel
 * @property string $symbol
 * @property string $namen
 * @property int $hinweis_lebensmittel
 * @property int $sortierung
 * @property int $aktiv
 */
class Kategorie extends ActiveRecord
{
    /** @var array<int, self>|null je Anfrage */
    private static $cache = null;

    public static function tableName()
    {
        return 'nexus_markt_kategorie';
    }

    public function rules()
    {
        return [
            [['symbol'], 'trim'],
            ['symbol', 'string', 'max' => 16],
            ['sortierung', 'integer'],
            ['aktiv', 'boolean'],
            ['hinweis_lebensmittel', 'boolean'],
        ];
    }

    /** @return array<int, self> alle, auch abgeschaltete (fuer bestehende Anzeigen), nach Sortierung */
    public static function alle(): array
    {
        if (self::$cache === null) {
            self::$cache = self::find()->orderBy(['sortierung' => SORT_ASC, 'id' => SORT_ASC])->indexBy('id')->all();
        }
        return self::$cache;
    }

    /** @return array<int, self> */
    public static function aktive(): array
    {
        return array_filter(self::alle(), fn(self $k) => (bool)$k->aktiv);
    }

    public static function vergessen(): void
    {
        self::$cache = null;
    }

    public function name(): string
    {
        $namen = json_decode((string)$this->namen, true) ?: [];
        return (string)($namen[Texte::sprache()] ?? $namen['de'] ?? reset($namen) ?: $this->schluessel);
    }

    public function anzeige(): string
    {
        return trim($this->symbol . ' ' . $this->name());
    }

    /** Neuer oder geaenderter Name: gilt fuer alle Sprachen (Uebersetzungen pflegt niemand von Hand) */
    public function setzeName(string $name): void
    {
        $alt = json_decode((string)$this->namen, true) ?: [];
        $vorher = $alt[Texte::sprache()] ?? $alt['de'] ?? null;
        $this->namen = json_encode($vorher === $name ? $alt : ['de' => $name], JSON_UNESCAPED_UNICODE);
    }
}
