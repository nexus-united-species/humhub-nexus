<?php

namespace nexus\modules\marktplatz;

use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\user\models\User;
use nexus\modules\marktplatz\services\Markt;
use nexus\modules\marktplatz\services\Suche;
use nexus\modules\marktplatz\services\Texte;
use nexus\modules\marktplatz\widgets\MarktKachel;
use Throwable;
use Yii;
use yii\helpers\Url;

class Events
{
    /** Zwischen "Mitgestalten" (250) und "Karte" (260) */
    private const MENUE_OBEN = 255;
    private const STARTSEITE = 150;
    private const MENUE_KREIS = 600;

    public static function onObenMenue($event): void
    {
        try {
            if (Yii::$app->user->isGuest || Module::instanz()?->marktKreis() === null) {
                return;
            }
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('menue'),
                'url' => Url::to(['/nexus-marktplatz/markt/index']),
                'icon' => 'shopping-basket',
                'sortOrder' => self::MENUE_OBEN,
                'isActive' => Yii::$app->controller?->module?->id === 'nexus-marktplatz',
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-marktplatz: obere Leiste: ' . $e->getMessage(), 'nexus-marktplatz');
        }
    }

    public static function onStartseite($event): void
    {
        try {
            if (Yii::$app->user->getIdentity() instanceof User && Module::instanz()?->marktKreis() !== null) {
                $event->sender->addWidget(MarktKachel::class, [], ['sortOrder' => self::STARTSEITE]);
            }
        } catch (Throwable $e) {
            Yii::error('nexus-marktplatz: Startseite: ' . $e->getMessage(), 'nexus-marktplatz');
        }
    }

    /** Reiter "Marktplatz" in einem Kreis, fuer den es laufende Anzeigen gibt (Orts-Kreise) */
    public static function onKreisMenue($event): void
    {
        try {
            $kreis = $event->sender->space ?? null;
            if (!$kreis instanceof Space || Yii::$app->user->isGuest) {
                return;
            }
            $anzahl = Suche::anzahlImKreis((int)$kreis->id);
            if ($anzahl === 0) {
                return;
            }
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('menue') . " ($anzahl)",
                'url' => Url::to(['/nexus-marktplatz/markt/index', 'kreis' => $kreis->id]),
                'icon' => 'shopping-basket',
                'sortOrder' => self::MENUE_KREIS,
                'isActive' => false,
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-marktplatz: Kreis-Menue: ' . $e->getMessage(), 'nexus-marktplatz');
        }
    }

    public static function onTaeglich($event): void
    {
        try {
            $n = Markt::erinnern();
            if ($n > 0) {
                Yii::info("nexus-marktplatz: $n Erinnerung(en) an ablaufende Anzeigen", 'nexus-marktplatz');
            }
        } catch (Throwable $e) {
            Yii::error('nexus-marktplatz: Erinnerung: ' . $e->getMessage(), 'nexus-marktplatz');
        }
    }
}
