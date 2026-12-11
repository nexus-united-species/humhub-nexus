<?php

use humhub\commands\CronController;
use humhub\modules\space\widgets\Menu;
use humhub\widgets\TopMenu;
use yii\base\Widget;

return [
    'id' => 'nexus-gaeste',
    'class' => 'nexus\modules\gaeste\Module',
    'namespace' => 'nexus\modules\gaeste',
    'events' => [
        // Der Zaun: ein Gast kommt nur in seine Kreise (vor JEDER Aktion; nur Kern-Klassen, siehe CLAUDE.md)
        ['class' => \yii\base\Controller::class, 'event' => \yii\base\Controller::EVENT_BEFORE_ACTION, 'callback' => ['nexus\modules\gaeste\Events', 'onVorAktion']],
        // Menuepunkt "Gaeste" im Kreis
        ['class' => Menu::class, 'event' => Menu::EVENT_INIT, 'callback' => ['nexus\modules\gaeste\Events', 'onKreisMenue']],
        // Obere Leiste fuer Gaeste: nur ihre Kreise
        ['class' => TopMenu::class, 'event' => Widget::EVENT_BEFORE_RUN, 'callback' => ['nexus\modules\gaeste\Events', 'onObenMenue']],
        // Aufstieg: erste Anmeldung ueber Authentik mit der E-Mail des Gastes macht ihn zum Mitgestalter
        ['class' => \humhub\modules\user\controllers\AuthController::class, 'event' => \humhub\modules\user\controllers\AuthController::EVENT_AFTER_LOGIN, 'callback' => ['nexus\modules\gaeste\Events', 'onAngemeldet']],
        // Taeglich: abgelaufene Gaeste stilllegen
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_DAILY_RUN, 'callback' => ['nexus\modules\gaeste\Events', 'onTaeglich']],
    ],
];
