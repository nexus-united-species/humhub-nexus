<?php

namespace nexus\modules\agora\notifications;

use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\targets\BaseTarget;
use humhub\modules\notification\targets\MailTarget;
use nexus\modules\agora\services\Texte;

/**
 * Agora-Benachrichtigungen: Glocke (und Handy) ja, E-Mail standardmaessig NEIN -- jede Agora-Meldung geht an den
 * ganzen Kreis, als E-Mail waere das zu viel (Mailmenge, Sperre im Oktober 2026). Jede Person kann E-Mails in ihren
 * Benachrichtigungs-Einstellungen selbst einschalten.
 */
class AgoraKategorie extends NotificationCategory
{
    public $id = 'nexus_agora';
    public $sortOrder = 400;

    public function getTitle()
    {
        return Texte::t('agora');
    }

    public function getDescription()
    {
        return Texte::t('benachrichtigung_kategorie');
    }

    public function getDefaultSetting(BaseTarget $target)
    {
        if ($target->id === MailTarget::getId()) {
            return false;
        }
        return parent::getDefaultSetting($target);
    }
}
