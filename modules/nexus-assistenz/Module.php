<?php

namespace nexus\modules\assistenz;

use Yii;

/**
 * Assistenz fuer den Posteingang einer Person.
 *
 * Eine Person (inhaber) bekommt viele private Nachrichten und moechte, dass eine oder mehrere Vertrauenspersonen
 * (assistenz) mitlesen und in Absprache antworten. Bewusst OFFEN, nicht heimlich:
 * - Wer der Person eine neue Nachricht schreibt, sieht vorher einen Hinweis (Fenster "Neue Nachricht" und unter
 *   der Unterhaltung).
 * - Die Assistenz tritt der Unterhaltung als normale Teilnehmerin bei (sichtbar, "ist beigetreten") und antwortet
 *   unter ihrem eigenen Namen. Kein Zugriff auf das Konto der Person.
 * - Nur Unterhaltungen zu zweit, die NACH dem Stichtag (ab) begonnen wurden -- aeltere Nachrichten wurden ohne
 *   Hinweis geschrieben und bleiben privat. Gruppen-Unterhaltungen bleiben unberuehrt.
 * - Die Person kann jede Unterhaltung auf "Nur fuer mich" stellen (Assistenz verlaesst sie und kommt nicht wieder).
 *
 * Einstellungen in common.php: 'nexus-assistenz' => ['inhaber' => <Konto>, 'assistenz' => [<Konten>],
 * 'ab' => 'JJJJ-MM-TT HH:MM:SS', 'ohne' => [<Konten, deren Nachrichten nicht zaehlen, z.B. ein Bot>]].
 * Ohne inhaber/assistenz/ab tut das Modul nichts.
 */
class Module extends \humhub\components\Module
{
    public int $inhaber = 0;
    /** @var int[] */
    public array $assistenz = [];
    public string $ab = '';
    /** @var int[] */
    public array $ohne = [];

    public function getName()
    {
        return 'N.E.X.U.S. Assistenz';
    }

    public function getDescription()
    {
        return 'Eine Assistenz liest die privaten Nachrichten einer Person offen mit (mit Hinweis fuer die Absender).';
    }

    public static function instanz(): ?self
    {
        $m = Yii::$app->getModule('nexus-assistenz');
        return $m instanceof self ? $m : null;
    }

    public function aktiv(): bool
    {
        return $this->inhaber > 0 && $this->assistenz !== [] && strtotime($this->ab) !== false;
    }
}
