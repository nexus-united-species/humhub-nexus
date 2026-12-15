<?php

namespace nexus\modules\ideen\models;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\file\models\File;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\ideen\services\Texte;

/**
 * Ein Zettel auf der Ideenwand. Ein Inhalt des Kreises (nur fuer dessen Mitgestalter und Gaeste sichtbar), damit
 * Kommentare, Gefaellt mir, Emoji-Reaktionen und die Suche wie gewohnt laufen. Er erscheint bewusst NICHT im
 * Stream und erzeugt keine Aktivitaet -- sonst fluten Ideensammlungen den Kreis.
 *
 * @property int $id
 * @property int $kreis_id
 * @property int|null $gruppe_id
 * @property string $titel
 * @property string|null $text
 * @property string $farbe
 * @property int|null $zusammengelegt_mit
 * @property int|null $projekt_karte_id
 * @property string $created_at
 * @property int|null $created_by
 * @property string|null $updated_at
 */
class Idee extends ContentActiveRecord
{
    /** Schluessel => Farbton (als Tönung hinterlegt, damit es auch im dunklen Modus lesbar bleibt) */
    public const FARBEN = ['gelb', 'gruen', 'blau', 'rosa', 'lila', 'orange'];

    public $moduleId = 'nexus-ideen';
    public $streamChannel = null;
    public $autoAddToWall = false;
    public $silentContentCreation = true;
    public $wallEntryClass = null;
    protected $createPermission = null;
    protected $managePermission = null;

    /** Hochgeladenes Bild (Datei-GUIDs aus dem Formular) */
    public $fileList;

    public static function tableName()
    {
        return 'nexus_idee';
    }

    public function rules()
    {
        return [
            [['titel', 'text'], 'trim'],
            ['titel', 'required'],
            ['titel', 'string', 'max' => 150],
            ['text', 'string', 'max' => 5000],
            ['farbe', 'in', 'range' => self::FARBEN],
            ['fileList', 'safe'],
        ];
    }

    public function getContentName()
    {
        return Texte::t('idee');
    }

    public function getContentDescription()
    {
        return $this->titel;
    }

    public function getIcon()
    {
        return 'lightbulb-o';
    }

    public function getSearchAttributes()
    {
        return ['titel' => $this->titel, 'text' => (string)$this->text];
    }

    /** Nur ueber die Knoepfe der Ideenwand -- HumHubs eigenes Bearbeiten am Inhalt bleibt aus */
    public function canEdit($user = null): bool
    {
        return false;
    }

    public function getUrl($scheme = false)
    {
        return $this->kreis()->createUrl('/nexus-ideen/wand/ansicht', ['id' => $this->id], $scheme);
    }

    public function kreis(): Space
    {
        if (!$this->isRelationPopulated('kreisRel')) {
            $this->populateRelation('kreisRel', Space::findOne(['id' => $this->kreis_id]));
        }
        return $this->getRelatedRecords()['kreisRel'];
    }

    public function verfasser(): ?User
    {
        return $this->created_by ? User::findOne(['id' => $this->created_by]) : null;
    }

    /** Erstes Bild des Zettels (oder null) */
    public function bild(): ?File
    {
        foreach ($this->fileManager->findAll() as $datei) {
            if (str_starts_with((string)$datei->mime_type, 'image/')) {
                return $datei;
            }
        }
        return null;
    }

    /**
     * Veroeffentlichte Zettel eines Kreises (ohne geloeschte; HumHub loescht zuerst nur weich).
     * Zusammengelegte sind mit drin -- wer sie ausblenden will, filtert zusammengelegt_mit selbst.
     */
    public static function imKreis(Space $kreis): \yii\db\ActiveQuery
    {
        return self::find()->joinWith('content')
            ->where(['nexus_idee.kreis_id' => $kreis->id, 'content.state' => \humhub\modules\content\models\Content::STATE_PUBLISHED]);
    }

    public function anzahlKommentare(): int
    {
        return (int)\humhub\modules\comment\models\Comment::find()->where(['content_id' => $this->content->id])->count();
    }

    public function anzahlGefaelltMir(): int
    {
        return (int)(new \yii\db\Query())->from('like')
            ->where(['content_id' => $this->content->id, 'content_addon_record_id' => null])->count();
    }
}
