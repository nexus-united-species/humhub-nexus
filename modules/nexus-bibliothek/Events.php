<?php

namespace nexus\modules\bibliothek;

use humhub\modules\ui\menu\MenuLink;
use nexus\modules\bibliothek\services\Texte;
use Throwable;
use Yii;
use yii\helpers\Url;

class Events
{
    /** Ganz hinten in der oberen Navigation */
    private const MENUE_POSITION = 2000;

    public static function onTopMenuInit($event): void
    {
        try {
            $modul = Module::instanz();
            if ($modul === null || $modul->kreis <= 0 || Yii::$app->user->isGuest) {
                return;
            }
            $event->sender->addEntry(new MenuLink([
                'label' => $modul->text($modul->titel, Texte::t('menue')),
                'url' => Url::to(['/nexus-bibliothek/bibliothek/index']),
                'icon' => 'book',
                'sortOrder' => self::MENUE_POSITION,
                'isActive' => Yii::$app->controller !== null && Yii::$app->controller->module !== null
                    && Yii::$app->controller->module->id === 'nexus-bibliothek',
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-bibliothek (Menue): ' . $e->getMessage(), 'nexus-bibliothek');
        }
    }
}
