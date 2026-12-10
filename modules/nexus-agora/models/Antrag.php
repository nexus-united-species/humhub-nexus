<?php

namespace nexus\modules\agora\models;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\space\models\Space;
use nexus\modules\agora\services\Texte;

/**
 * Antrag (OneApp: proposal). Ein Inhalt des Kreises, damit Kommentare (= Diskussion) und Suche wie gewohnt laufen.
 * Er erscheint bewusst NICHT im Stream (eigene Benachrichtigungen an alle Mitgestalter) und erzeugt keine
 * HumHub-Aktivitaet "hat einen Inhalt erstellt".
 *
 * @property int $id
 * @property string $uid
 * @property int $cellId
 * @property int|null $creatorId
 * @property string $creatorName
 * @property string $title
 * @property string $description
 * @property string|null $category
 * @property string $votingMode
 * @property string $status
 * @property string $createdAt
 * @property string|null $discussionStartedAt
 * @property string|null $votingStartedAt
 * @property string|null $votingEndsAt
 * @property string|null $decidedAt
 * @property string|null $archivedAt
 * @property string|null $withdrawnAt
 * @property string $quorumRequired
 * @property int $gracePeriodHours
 * @property int $version
 * @property string|null $eligibleVoters
 * @property int|null $requiredVouches
 * @property string|null $resultSummary
 * @property string|null $resultReason
 * @property int|null $resultYes
 * @property int|null $resultNo
 * @property int|null $resultAbstain
 * @property string|null $resultParticipation
 * @property int|null $runoffOfProposalId
 */
class Antrag extends ContentActiveRecord
{
    public const DRAFT = 'DRAFT';
    public const DISCUSSION = 'DISCUSSION';
    public const VOTING = 'VOTING';
    public const VOTING_ENDED = 'VOTING_ENDED';
    public const DECIDED = 'DECIDED';
    public const ARCHIVED = 'ARCHIVED';
    public const WITHDRAWN = 'WITHDRAWN';

    public const YES_NO_ABSTAIN = 'YES_NO_ABSTAIN';
    public const SINGLE_CHOICE = 'SINGLE_CHOICE';
    public const CANDIDATE_CHOICE = 'CANDIDATE_CHOICE';

    /** Reihenfolge = Anzeige im Formular, Schluessel wie in der OneApp */
    public const KATEGORIEN = ['umwelt' => '🌱', 'finanzen' => '💰', 'it' => '💻', 'soziales' => '🤝', 'gesundheit' => '❤️', 'bildung' => '📚', 'sonstiges' => '📋'];

    public $moduleId = 'nexus-agora';
    public $streamChannel = null;
    public $autoAddToWall = false;
    public $silentContentCreation = true;
    public $wallEntryClass = null;
    protected $createPermission = null;
    protected $managePermission = null;

    public static function tableName()
    {
        return 'nexus_agora_proposal';
    }

    public function rules()
    {
        return [
            [['title', 'description'], 'trim'],
            [['title', 'description'], 'required'],
            ['title', 'string', 'max' => 190],
            ['description', 'string', 'max' => 20000],
            ['category', 'in', 'range' => array_keys(self::KATEGORIEN)],
            ['votingMode', 'in', 'range' => [self::YES_NO_ABSTAIN, self::SINGLE_CHOICE]],
        ];
    }

    public function getContentName()
    {
        return Texte::t('antrag');
    }

    public function getContentDescription()
    {
        return $this->title;
    }

    public function getIcon()
    {
        return 'university';
    }

    public function getSearchAttributes()
    {
        return ['title' => $this->title, 'description' => $this->description];
    }

    /** Nur ueber die Agora-Knoepfe -- HumHubs "Bearbeiten/Loeschen" am Inhalt bleibt aus (Historie muss vollstaendig sein) */
    public function canEdit($user = null): bool
    {
        return false;
    }

    public function getUrl($scheme = false)
    {
        return $this->kreis()->createUrl('/nexus-agora/agora/ansicht', ['id' => $this->id], $scheme);
    }

    public function kreis(): Space
    {
        if (!$this->isRelationPopulated('kreisRel')) {
            $this->populateRelation('kreisRel', Space::findOne(['id' => $this->cellId]));
        }
        return $this->getRelatedRecords()['kreisRel'];
    }

    public function getOptionen()
    {
        return $this->hasMany(Option::class, ['proposalId' => 'id'])->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /** @return int[]|null NULL = Abstimmung noch nicht gestartet; [] = niemand stimmberechtigt (nicht verwechseln) */
    public function stimmberechtigte(): ?array
    {
        if ($this->eligibleVoters === null) {
            return null;
        }
        $liste = json_decode($this->eligibleVoters, true);
        return is_array($liste) ? array_map('intval', $liste) : [];
    }

    public function istStimmberechtigt(int $userId): bool
    {
        return in_array($userId, $this->stimmberechtigte() ?? [], true);
    }

    public function kategorieAnzeige(): string
    {
        if ($this->category === null || !isset(self::KATEGORIEN[$this->category])) {
            return '';
        }
        return self::KATEGORIEN[$this->category] . ' ' . Texte::t('kat_' . $this->category);
    }

    public static function neueUid(): string
    {
        $zeichen = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $uid = '';
        for ($i = 0; $i < 32; $i++) {
            $uid .= $zeichen[random_int(0, 35)];
        }
        return $uid;
    }
}
