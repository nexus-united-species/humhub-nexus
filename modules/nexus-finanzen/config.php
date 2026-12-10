<?php

use humhub\commands\CronController;
use humhub\widgets\LayoutAddons;
use humhub\widgets\TopMenu;

return [
    'id' => 'nexus-finanzen',
    'class' => 'nexus\modules\finanzen\Module',
    'namespace' => 'nexus\modules\finanzen',
    'events' => [
        // "Finanzierung" oben in der Navigation -- fuer alle angemeldeten Mitgestalter
        ['class' => TopMenu::class, 'event' => TopMenu::EVENT_INIT, 'callback' => ['nexus\modules\finanzen\Events', 'onTopMenuInit']],
        // Spendenbalken oben auf jeder Seite (Beschluss Kreis 1, Dez. 2026) -- auch am Handy sichtbar
        ['class' => LayoutAddons::class, 'event' => LayoutAddons::EVENT_INIT, 'callback' => ['nexus\modules\finanzen\Events', 'onLayoutAddons']],
        // Stuendlich: neue Stripe-Zahlungen abholen
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_HOURLY_RUN, 'callback' => ['nexus\modules\finanzen\Events', 'onStuendlich']],
    ],
    // php yii finanzen/stripe --seit=2026-10-01 [--echt]
    'consoleControllerMap' => [
        'finanzen' => 'nexus\modules\finanzen\commands\FinanzenController',
    ],
];
