<?php

namespace nexus\modules\assistenz;

use humhub\modules\mail\models\AbstractMessageEntry;
use humhub\modules\mail\widgets\Messages;
use nexus\modules\assistenz\assets\AssistenzAsset;
use nexus\modules\assistenz\services\Anzeige;
use nexus\modules\assistenz\services\Assistenz;
use Throwable;
use Yii;

class Events
{
    public static function onEintrag($event): void
    {
        try {
            $modul = Module::instanz();
            if ($modul !== null && $event->sender instanceof AbstractMessageEntry) {
                (new Assistenz($modul))->nachEintrag($event->sender);
            }
        } catch (Throwable $e) {
            Yii::error('nexus-assistenz (Aufnehmen): ' . $e->getMessage(), 'nexus-assistenz');
        }
    }

    /** Unter der Unterhaltung: Hinweis fuer das Gegenueber, "Nur fuer mich" fuer die Person */
    public static function onUnterhaltungGezeigt($event): void
    {
        try {
            // Nur beim ersten Aufbau -- beim Nachladen aelterer/neuer Nachrichten gibt es "entries"
            if ($event->sender instanceof Messages && $event->sender->message !== null && $event->sender->entries === null) {
                $modul = Module::instanz();
                if ($modul !== null && $modul->aktiv() && !Yii::$app->user->isGuest) {
                    $event->result .= Anzeige::unterUnterhaltung($modul, $event->sender->message);
                }
            }
        } catch (Throwable $e) {
            Yii::error('nexus-assistenz (Anzeige): ' . $e->getMessage(), 'nexus-assistenz');
        }
    }

    /** Skript fuer den Hinweis im Fenster "Neue Nachricht" (und die Rueckfrage bei "Nur fuer mich") */
    public static function onLayoutAddonInit($event): void
    {
        try {
            $modul = Module::instanz();
            if ($modul === null || !$modul->aktiv() || Yii::$app->user->isGuest) {
                return;
            }
            AssistenzAsset::register(Yii::$app->view);
            Anzeige::skriptDaten($modul);
        } catch (Throwable $e) {
            Yii::error('nexus-assistenz (Skript): ' . $e->getMessage(), 'nexus-assistenz');
        }
    }
}
