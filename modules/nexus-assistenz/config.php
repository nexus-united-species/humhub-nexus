<?php

use humhub\modules\mail\models\AbstractMessageEntry;
use humhub\modules\mail\widgets\Messages;
use humhub\widgets\LayoutAddons;
use yii\base\Widget;
use yii\db\ActiveRecord;

return [
    'id' => 'nexus-assistenz',
    'class' => 'nexus\modules\assistenz\Module',
    'namespace' => 'nexus\modules\assistenz',
    'events' => [
        // Neue Nachricht an die Person: Assistenz in die Unterhaltung holen (nur neue 1:1-Unterhaltungen)
        ['class' => AbstractMessageEntry::class, 'event' => ActiveRecord::EVENT_AFTER_INSERT, 'callback' => ['nexus\modules\assistenz\Events', 'onEintrag']],
        // Hinweis bzw. "Nur fuer mich" unter der Unterhaltung
        ['class' => Messages::class, 'event' => Widget::EVENT_AFTER_RUN, 'callback' => ['nexus\modules\assistenz\Events', 'onUnterhaltungGezeigt']],
        // Hinweis im Fenster "Neue Nachricht"
        ['class' => LayoutAddons::class, 'event' => LayoutAddons::EVENT_INIT, 'callback' => ['nexus\modules\assistenz\Events', 'onLayoutAddonInit']],
    ],
];
