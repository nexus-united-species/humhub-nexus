<?php

use humhub\modules\space\widgets\Menu;

return [
    'id' => 'nexus-ideen',
    'class' => 'nexus\modules\ideen\Module',
    'namespace' => 'nexus\modules\ideen',
    'events' => [
        // Menuepunkt "Ideenwand" in Kreisen, in denen das Modul eingeschaltet ist
        ['class' => Menu::class, 'event' => Menu::EVENT_INIT, 'callback' => ['nexus\modules\ideen\Events', 'onKreisMenue']],
    ],
];
