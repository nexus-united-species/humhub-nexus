<?php

namespace nexus\modules\finanzen;

use humhub\modules\ui\menu\MenuLink;
use nexus\modules\finanzen\services\Stripe;
use nexus\modules\finanzen\services\Texte;
use nexus\modules\finanzen\widgets\Spendenbalken;
use Throwable;
use Yii;
use yii\helpers\Url;

class Events
{
    public static function onTopMenuInit($event): void
    {
        try {
            $modul = Module::instanz();
            if (Yii::$app->user->isGuest || $modul === null || !$modul->darfSehen(Yii::$app->user->getIdentity())) {
                return;
            }
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('nav'),
                'url' => Url::to(['/nexus-finanzen/ampel/index']),
                'icon' => 'heartbeat',
                'sortOrder' => 600,
                'isActive' => Yii::$app->controller !== null && Yii::$app->controller->module !== null
                    && Yii::$app->controller->module->id === 'nexus-finanzen',
            ]));
        } catch (Throwable $e) {
            // Ein Fehler hier darf nie die ganze Navigation (und damit jede Seite) kaputt machen.
            Yii::error('nexus-finanzen: Menue-Eintrag fehlgeschlagen: ' . $e->getMessage(), 'nexus-finanzen');
        }
    }

    /** Spendenbalken fuer alle Angemeldeten, wenn die Ampel fuer alle sichtbar ist und der Balken eingeschaltet. */
    public static function onLayoutAddons($event): void
    {
        try {
            $modul = Module::instanz();
            if (Yii::$app->user->isGuest || $modul === null || !$modul->balkenAn() || !$modul->darfSehen(Yii::$app->user->getIdentity())) {
                return;
            }
            $event->sender->addWidget(Spendenbalken::class);
        } catch (Throwable $e) {
            Yii::error('nexus-finanzen: Spendenbalken: ' . $e->getMessage(), 'nexus-finanzen');
        }
    }

    public static function onStuendlich($event): void
    {
        Stripe::stuendlich();
    }
}
