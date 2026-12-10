<?php

namespace nexus\modules\agora;

use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use nexus\modules\agora\services\Ablauf;
use nexus\modules\agora\services\Texte;
use Throwable;
use Yii;

class Events
{
    private const MENUE_KREIS = 105;   // direkt unter "Stream" (100), vor "Projekte & Teams" (110)

    public static function onKreisMenue($event): void
    {
        try {
            $kreis = $event->sender->space ?? null;
            if (!$kreis instanceof Space || Yii::$app->user->isGuest || !Module::istAn($kreis)) {
                return;
            }
            $c = Yii::$app->controller;
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('agora'),
                'url' => $kreis->createUrl('/nexus-agora/agora/index'),
                'icon' => 'university',
                'sortOrder' => self::MENUE_KREIS,
                'isActive' => $c !== null && $c->module !== null && $c->module->id === 'nexus-agora',
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Kreis-Menue: ' . $e->getMessage(), 'nexus-agora');
        }
    }

    public static function onStuendlich($event): void
    {
        try {
            Ablauf::faelligeAuswerten();
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Auswerten: ' . $e->getMessage(), 'nexus-agora');
        }
    }
}
