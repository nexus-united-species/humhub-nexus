<?php

namespace nexus\modules\marktplatz\models;

use nexus\modules\marktplatz\services\Texte;
use yii\db\ActiveRecord;

/**
 * Was eine Anzeige annimmt: eine Waehrung (Euro, Gradido, ...), Tausch, Zeit oder Verschenken. Die Admins legen
 * die Liste selbst an. Nur ein Hinweis fuer die Menschen -- bezahlt wird nie ueber das Portal.
 *
 * @property int $id
 * @property string $name
 * @property string|null $namen   Uebersetzungen (JSON), nur fuer die mitgelieferten Eintraege
 * @property string $zeichen
 * @property string $symbol
 * @property string $art          waehrung|tausch|zeit|geschenk
 * @property string $beschreibung
 * @property string $link
 * @property int $sortierung
 * @property int $aktiv
 */
class Waehrung extends ActiveRecord
{
    public const ARTEN = ['waehrung', 'tausch', 'zeit', 'geschenk'];

    /** @var array<int, self>|null */
    private static $cache = null;

    public static function tableName()
    {
        return 'nexus_markt_waehrung';
    }

    public function rules()
    {
        return [
            [['name', 'zeichen', 'symbol', 'beschreibung', 'link'], 'trim'],
            ['name', 'required'],
            ['name', 'string', 'max' => 60],
            ['zeichen', 'string', 'max' => 12],
            ['symbol', 'string', 'max' => 16],
            ['beschreibung', 'string', 'max' => 500],
            ['link', 'url', 'defaultScheme' => 'https', 'validSchemes' => ['https', 'http']],
            ['link', 'string', 'max' => 255],
            ['art', 'in', 'range' => self::ARTEN],
            ['sortierung', 'integer'],
            ['aktiv', 'boolean'],
        ];
    }

    /** @return array<int, self> */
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
        return array_filter(self::alle(), fn(self $w) => (bool)$w->aktiv);
    }

    public static function vergessen(): void
    {
        self::$cache = null;
    }

    public function anzeigeName(): string
    {
        $namen = $this->namen ? (json_decode($this->namen, true) ?: []) : [];
        return (string)($namen[Texte::sprache()] ?? $this->name);
    }

    public function anzeige(): string
    {
        return trim($this->symbol . ' ' . $this->anzeigeName());
    }

    /** Verschenken hat keinen Preis; alles andere darf einen haben ("20", "2 Std.", "gegen Gartenhilfe") */
    public function mitPreis(): bool
    {
        return $this->art !== 'geschenk';
    }

    /** Preis mit Zeichen, z. B. "20 €" -- steht das Zeichen schon drin, nicht doppelt */
    public function preisText(string $preis): string
    {
        $preis = trim($preis);
        if ($preis === '' || $this->zeichen === '' || $this->art === 'tausch' || mb_stripos($preis, $this->zeichen) !== false) {
            return $preis;
        }
        return is_numeric(str_replace([',', '.'], '', $preis)) ? $preis . ' ' . $this->zeichen : $preis;
    }

    public function setzeName(string $name): void
    {
        if ($name !== $this->anzeigeName()) {
            $this->name = $name;
            $this->namen = null;
        }
    }
}
