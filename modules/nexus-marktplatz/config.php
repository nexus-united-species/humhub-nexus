<?php

use humhub\commands\CronController;
use humhub\modules\dashboard\widgets\Sidebar;
use humhub\modules\space\widgets\Menu;
use humhub\widgets\TopMenu;

return [
    'id' => 'nexus-marktplatz',
    'class' => 'nexus\modules\marktplatz\Module',
    'namespace' => 'nexus\modules\marktplatz',
    'events' => [
        // "Marktplatz" oben in der Leiste
        ['class' => TopMenu::class, 'event' => TopMenu::EVENT_INIT, 'callback' => ['nexus\modules\marktplatz\Events', 'onObenMenue']],
        // Kachel mit wechselnden Anzeigen rechts auf der Startseite
        ['class' => Sidebar::class, 'event' => Sidebar::EVENT_INIT, 'callback' => ['nexus\modules\marktplatz\Events', 'onStartseite']],
        // Reiter "Marktplatz" in Kreisen, fuer die es Anzeigen gibt (Orts-Kreise)
        ['class' => Menu::class, 'event' => Menu::EVENT_INIT, 'callback' => ['nexus\modules\marktplatz\Events', 'onKreisMenue']],
        // Erinnerung kurz vor Ablauf einer Anzeige
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_DAILY_RUN, 'callback' => ['nexus\modules\marktplatz\Events', 'onTaeglich']],
    ],
];
