<?php

namespace nexus\modules\marktplatz\models;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\user\models\User;
use nexus\modules\marktplatz\services\Texte;
use yii\helpers\Url;

/**
 * Eine Anzeige. Ein Inhalt im Marktplatz-Kreis (Kommentare, Suche), nicht im Stream, ohne HumHub-Aktivitaet.
 *
 * @property int $id
 * @property int $user_id
 * @property string $art         biete|suche
 * @property int $kategorie_id
 * @property string $titel
 * @property string $beschreibung
 * @property string $ort
 * @property string|null $lat
 * @property string|null $lng
 * @property int $online
 * @property string $bis          Datum (letzter Tag, an dem die Anzeige laeuft)
 * @property string $stand        verfuegbar|reserviert|erledigt
 * @property int $gewerblich
 * @property string $anbieter_name
 * @property string $anbieter_anschrift
 * @property string $anbieter_email
 * @property int $oeffentlich
 * @property int|null $ortskreis_id
 * @property int $ausgeblendet
 * @property string|null $ausgeblendet_grund
 * @property int|null $ausgeblendet_von
 * @property string|null $erinnert_am
 * @property string $erstellt_am
 * @property string $geaendert_am
 */
class Anzeige extends ContentActiveRecord
{
    public const BIETE = 'biete';
    public const SUCHE = 'suche';
    public const VERFUEGBAR = 'verfuegbar';
    public const RESERVIERT = 'reserviert';
    public const ERLEDIGT = 'erledigt';
    public const STAENDE = [self::VERFUEGBAR, self::RESERVIERT, self::ERLEDIGT];

    public $moduleId = 'nexus-marktplatz';
    public $streamChannel = null;
    public $autoAddToWall = false;
    public $silentContentCreation = true;
    public $wallEntryClass = null;
    protected $createPermission = null;
    protected $managePermission = null;

    public static function tableName()
    {
        return 'nexus_markt_anzeige';
    }

    public function rules()
    {
        return [
            [['titel', 'beschreibung', 'ort', 'anbieter_name', 'anbieter_anschrift', 'anbieter_email'], 'trim'],
            [['titel', 'beschreibung', 'art', 'kategorie_id', 'bis'], 'required'],
            ['titel', 'string', 'min' => 3, 'max' => 120],
            ['beschreibung', 'string', 'max' => 5000],
            ['ort', 'string', 'max' => 120],
            ['art', 'in', 'range' => [self::BIETE, self::SUCHE]],
            ['stand', 'in', 'range' => self::STAENDE],
            ['kategorie_id', 'exist', 'targetClass' => Kategorie::class, 'targetAttribute' => 'id'],
            [['lat'], 'number', 'min' => -90, 'max' => 90],
            [['lng'], 'number', 'min' => -180, 'max' => 180],
            [['online', 'gewerblich', 'oeffentlich'], 'boolean'],
            ['bis', 'date', 'format' => 'php:Y-m-d'],
            ['anbieter_name', 'string', 'max' => 160],
            ['anbieter_anschrift', 'string', 'max' => 300],
            ['anbieter_email', 'email'],
            [['anbieter_name', 'anbieter_anschrift', 'anbieter_email'], 'required', 'when' => fn() => (bool)$this->gewerblich,
                'message' => Texte::t('gewerblich_pflicht')],
            ['ort', 'required', 'when' => fn() => !$this->online, 'message' => Texte::t('ort_pflicht')],
        ];
    }

    public function getContentName()
    {
        return Texte::t('anzeige');
    }

    public function getContentDescription()
    {
        return $this->titel;
    }

    public function getIcon()
    {
        return 'shopping-basket';
    }

    public function getSearchAttributes()
    {
        return ['titel' => $this->titel, 'beschreibung' => $this->beschreibung, 'ort' => $this->ort];
    }

    /** Bearbeiten nur ueber die Marktplatz-Seiten (Bilder, Waehrungen, Laufzeit) */
    public function canEdit($user = null): bool
    {
        return false;
    }

    public function getUrl($scheme = false)
    {
        return Url::to(['/nexus-marktplatz/markt/anzeige', 'id' => $this->id], $scheme);
    }

    public function getKategorie()
    {
        return $this->hasOne(Kategorie::class, ['id' => 'kategorie_id']);
    }

    public function getBilder()
    {
        return $this->hasMany(Bild::class, ['anzeige_id' => 'id'])->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getPreise()
    {
        return $this->hasMany(AnzeigeWaehrung::class, ['anzeige_id' => 'id']);
    }

    public function getAnbieter()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function abgelaufen(): bool
    {
        return $this->bis < gmdate('Y-m-d');
    }

    /** Fuer alle sichtbar in Liste, Karte und Kachel */
    public function laeuft(): bool
    {
        return !$this->ausgeblendet && $this->stand !== self::ERLEDIGT && !$this->abgelaufen();
    }

    /** @return array<int, array{waehrung: Waehrung, preis: string}> in der Reihenfolge der Waehrungsliste */
    public function annahmen(): array
    {
        $liste = [];
        foreach ($this->preise as $p) {
            $w = Waehrung::alle()[(int)$p->waehrung_id] ?? null;
            if ($w !== null) {
                $liste[] = ['waehrung' => $w, 'preis' => (string)$p->preis];
            }
        }
        usort($liste, fn($a, $b) => [$a['waehrung']->sortierung, $a['waehrung']->id] <=> [$b['waehrung']->sortierung, $b['waehrung']->id]);
        return $liste;
    }

    public function titelbild(): ?Bild
    {
        return $this->bilder[0] ?? null;
    }

    public function hatOrt(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }
}
