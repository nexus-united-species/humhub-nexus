<?php

use humhub\commands\CronController;
use humhub\modules\space\widgets\Menu;

return [
    'id' => 'nexus-agora',
    'class' => 'nexus\modules\agora\Module',
    'namespace' => 'nexus\modules\agora',
    'events' => [
        // Menuepunkt "Agora" in Kreisen, in denen das Modul eingeschaltet ist
        ['class' => Menu::class, 'event' => Menu::EVENT_INIT, 'callback' => ['nexus\modules\agora\Events', 'onKreisMenue']],
        // Abgelaufene Abstimmungen beenden und auszaehlen (zusaetzlich beim Oeffnen der Agora)
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_HOURLY_RUN, 'callback' => ['nexus\modules\agora\Events', 'onStuendlich']],
    ],
];
