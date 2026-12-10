<?php

namespace nexus\modules\marktplatz\notifications;

use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\targets\BaseTarget;
use humhub\modules\notification\targets\MailTarget;
use nexus\modules\marktplatz\services\Texte;

/**
 * Marktplatz-Meldungen (Suchauftraege): Glocke und Handy ja, E-Mail standardmaessig NEIN (Mailmenge). Jede Person kann
 * E-Mails in ihren Benachrichtigungs-Einstellungen selbst einschalten.
 */
class MarktKategorie extends NotificationCategory
{
    public $id = 'nexus_marktplatz';
    public $sortOrder = 410;

    public function getTitle()
    {
        return Texte::t('titel');
    }

    public function getDescription()
    {
        return Texte::t('abo_kategorie');
    }

    public function getDefaultSetting(BaseTarget $target)
    {
        if ($target->id === MailTarget::getId()) {
            return false;
        }
        return parent::getDefaultSetting($target);
    }
}
