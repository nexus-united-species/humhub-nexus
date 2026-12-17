<?php

use humhub\widgets\TopMenu;

return [
    'id' => 'nexus-bibliothek',
    'class' => 'nexus\modules\bibliothek\Module',
    'namespace' => 'nexus\modules\bibliothek',
    'events' => [
        ['class' => TopMenu::class, 'event' => TopMenu::EVENT_INIT, 'callback' => ['nexus\modules\bibliothek\Events', 'onTopMenuInit']],
    ],
];
