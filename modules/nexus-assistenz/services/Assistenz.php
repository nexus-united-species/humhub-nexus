<?php

namespace nexus\modules\assistenz\services;

use humhub\modules\mail\models\AbstractMessageEntry;
use humhub\modules\mail\models\Message;
use humhub\modules\mail\models\MessageEntry;
use humhub\modules\mail\models\MessageNotification;
use humhub\modules\mail\models\UserMessage;
use humhub\modules\user\models\User;
use nexus\modules\assistenz\Module;
use Yii;
use yii\db\Connection;
use yii\db\Query;

/** Regeln der Assistenz (siehe Module.php) */
class Assistenz
{
    public const TABELLE = 'nexus_assistenz_unterhaltung';
    public const DABEI = 'dabei';
    public const PRIVAT = 'privat';

    public function __construct(private Module $modul)
    {
    }

    /**
     * Neue Nachricht gespeichert. Beim Beginn einer Unterhaltung speichert das Nachrichten-Modul die erste
     * Nachricht in einer Transaktion, bevor alle Teilnehmer eingetragen sind, und benachrichtigt noch darin --
     * deshalb erst nach dem Abschluss pruefen und die Assistenz dann selbst benachrichtigen.
     */
    public function nachEintrag(AbstractMessageEntry $eintrag): void
    {
        if (!$eintrag instanceof MessageEntry || (int)$eintrag->type !== AbstractMessageEntry::TYPE_MESSAGE || !$this->modul->aktiv()) {
            return;
        }
        $db = Yii::$app->db;
        $transaktion = $db->getTransaction();
        if ($transaktion === null || !$transaktion->getIsActive()) {
            $this->aufnehmen($eintrag, false); // Antwort: das Modul benachrichtigt danach alle Teilnehmer
            return;
        }
        $nachher = null;
        $abbruch = null;
        $nachher = function () use ($db, $eintrag, &$nachher, &$abbruch): void {
            $db->off(Connection::EVENT_COMMIT_TRANSACTION, $nachher);
            $db->off(Connection::EVENT_ROLLBACK_TRANSACTION, $abbruch);
            $this->aufnehmen($eintrag, true);
        };
        $abbruch = function () use ($db, &$nachher, &$abbruch): void {
            $db->off(Connection::EVENT_COMMIT_TRANSACTION, $nachher);
            $db->off(Connection::EVENT_ROLLBACK_TRANSACTION, $abbruch);
        };
        $db->on(Connection::EVENT_COMMIT_TRANSACTION, $nachher);
        $db->on(Connection::EVENT_ROLLBACK_TRANSACTION, $abbruch);
    }

    /** @return bool ob mindestens eine Assistenz aufgenommen wurde */
    public function aufnehmen(MessageEntry $eintrag, bool $selbstBenachrichtigen): bool
    {
        $nachricht = Message::findOne($eintrag->message_id);
        $autor = (int)$eintrag->user_id;
        if ($nachricht === null || $autor === $this->modul->inhaber || in_array($autor, $this->assistenzIds(), true)
            || in_array($autor, array_map('intval', $this->modul->ohne), true)) {
            return false;
        }
        if (!$this->unterhaltungZuZweit($nachricht, $autor)) {
            return false;
        }
        $neu = false;
        foreach ($this->assistenzKonten() as $person) {
            if ($this->status($nachricht->id, $person->id) !== null || $nachricht->isParticipant($person)) {
                continue; // schon einmal aufgenommen, "Nur fuer mich" oder ohnehin dabei
            }
            if (!$nachricht->addRecepient($person, false, true)) {
                Yii::error('nexus-assistenz: konnte Konto ' . $person->id . ' nicht in Unterhaltung ' . $nachricht->id . ' aufnehmen', 'nexus-assistenz');
                continue;
            }
            $this->setzeStatus($nachricht->id, $person->id, self::DABEI);
            if ($selbstBenachrichtigen) {
                $hinweis = new MessageNotification($nachricht, $eintrag);
                $hinweis->isNewConversation = true;
                $hinweis->notify($person);
            }
            $neu = true;
        }
        return $neu;
    }

    /**
     * Gilt die Assistenz fuer diese Unterhaltung? Nur Unterhaltungen seit dem Stichtag, in denen ausser den
     * Assistenzen genau die Person und ein Gegenueber sind.
     */
    public function unterhaltungZuZweit(Message $nachricht, ?int $gegenueber = null): bool
    {
        if (strtotime((string)$nachricht->created_at) < strtotime($this->modul->ab)) {
            return false;
        }
        $ids = array_map('intval', UserMessage::find()->where(['message_id' => $nachricht->id])->select('user_id')->column());
        $ohneAssistenz = array_values(array_diff($ids, $this->assistenzIds()));
        if (count($ohneAssistenz) !== 2 || !in_array($this->modul->inhaber, $ohneAssistenz, true)) {
            return false;
        }
        $anderer = $ohneAssistenz[0] === $this->modul->inhaber ? $ohneAssistenz[1] : $ohneAssistenz[0];
        if (in_array($anderer, array_map('intval', $this->modul->ohne), true)) {
            return false;
        }
        return $gegenueber === null || $gegenueber === $anderer;
    }

    /** "Nur fuer mich": alle Assistenzen verlassen die Unterhaltung und kommen nicht wieder */
    public function nurFuerInhaber(Message $nachricht): void
    {
        foreach ($this->assistenzKonten() as $person) {
            $this->setzeStatus($nachricht->id, $person->id, self::PRIVAT);
            if ($nachricht->isParticipant($person)) {
                $nachricht->leave($person->id);
            }
        }
    }

    /** Assistenzen wieder dazuholen */
    public function dazuholen(Message $nachricht): void
    {
        foreach ($this->assistenzKonten() as $person) {
            if (!$nachricht->isParticipant($person)) {
                $nachricht->addRecepient($person, false, true);
            }
            $this->setzeStatus($nachricht->id, $person->id, self::DABEI);
        }
    }

    public function istPrivat(Message $nachricht): bool
    {
        foreach ($this->assistenzIds() as $id) {
            if ($this->status($nachricht->id, $id) === self::PRIVAT) {
                return true;
            }
        }
        return false;
    }

    public function liestMit(Message $nachricht): bool
    {
        foreach ($this->assistenzKonten() as $person) {
            if ($nachricht->isParticipant($person)) {
                return true;
            }
        }
        return false;
    }

    public function status(int $nachrichtId, int $assistenzId): ?string
    {
        $s = (new Query())->select('status')->from(self::TABELLE)
            ->where(['message_id' => $nachrichtId, 'assistenz_id' => $assistenzId])->scalar();
        return $s === false ? null : (string)$s;
    }

    private function setzeStatus(int $nachrichtId, int $assistenzId, string $status): void
    {
        Yii::$app->db->createCommand()->upsert(self::TABELLE, [
            'message_id' => $nachrichtId,
            'assistenz_id' => $assistenzId,
            'status' => $status,
            'geaendert_am' => date('Y-m-d H:i:s'),
        ], ['status' => $status, 'geaendert_am' => date('Y-m-d H:i:s')])->execute();
    }

    /** @return int[] */
    public function assistenzIds(): array
    {
        return array_values(array_map('intval', $this->modul->assistenz));
    }

    /** @return User[] nur aktive Konten */
    public function assistenzKonten(): array
    {
        if ($this->assistenzIds() === []) {
            return [];
        }
        return User::find()->where(['id' => $this->assistenzIds(), 'status' => User::STATUS_ENABLED])->all();
    }

    public function inhaber(): ?User
    {
        return User::findOne(['id' => $this->modul->inhaber, 'status' => User::STATUS_ENABLED]);
    }

    /** "Isabel" bzw. "Isabel und Annie" */
    public function namen(): string
    {
        $namen = array_map(fn(User $u) => $u->displayName, $this->assistenzKonten());
        if (count($namen) < 2) {
            return (string)($namen[0] ?? '');
        }
        $letzter = array_pop($namen);
        return implode(', ', $namen) . ' ' . Texte::t('und') . ' ' . $letzter;
    }
}
