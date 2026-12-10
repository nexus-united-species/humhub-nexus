<?php

use humhub\commands\CronController;
use humhub\modules\space\widgets\HeaderCounterSet;
use humhub\modules\user\widgets\ProfileSidebar;
use humhub\modules\space\widgets\Menu;
use yii\base\Widget;

return [
    'id' => 'nexus-agora',
    'class' => 'nexus\modules\agora\Module',
    'namespace' => 'nexus\modules\agora',
    'events' => [
        // Menuepunkt "Agora" in Kreisen, in denen das Modul eingeschaltet ist
        ['class' => Menu::class, 'event' => Menu::EVENT_INIT, 'callback' => ['nexus\modules\agora\Events', 'onKreisMenue']],
        // Laufende Abstimmungen und Diskussionen oben im Kreiskopf neben Beitraege/Mitgestalter/Follower
        ['class' => HeaderCounterSet::class, 'event' => Widget::EVENT_INIT, 'callback' => ['nexus\modules\agora\Events', 'onKreisKopf']],
        // Persoenlich getroffen? Bestaetigen -- in der Seitenleiste jedes Profils
        ['class' => ProfileSidebar::class, 'event' => ProfileSidebar::EVENT_INIT, 'callback' => ['nexus\modules\agora\Events', 'onProfil']],
        // Abgelaufene Abstimmungen beenden und auszaehlen (zusaetzlich beim Oeffnen der Agora)
        ['class' => CronController::class, 'event' => CronController::EVENT_ON_HOURLY_RUN, 'callback' => ['nexus\modules\agora\Events', 'onStuendlich']],
    ],
];
