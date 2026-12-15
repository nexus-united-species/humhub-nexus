<?php

namespace nexus\modules\ideen;

use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use nexus\modules\ideen\models\Idee;
use nexus\modules\ideen\services\Rechte;
use nexus\modules\ideen\services\Texte;
use Throwable;
use Yii;

class Events
{
    /** Zwischen Agora (105) und "Projekte & Teams" (110) */
    private const MENUE_KREIS = 107;
    /** So lange gilt ein Zettel im Menue als "neu" */
    private const NEU_TAGE = 7;

    public static function onKreisMenue($event): void
    {
        try {
            $kreis = $event->sender->space ?? null;
            $ich = Yii::$app->user->getIdentity();
            if (!$kreis instanceof Space || $ich === null || !Module::istAn($kreis) || !Rechte::istImKreis($kreis, $ich)) {
                return;
            }
            $neu = (int)Idee::imKreis($kreis)->andWhere(['nexus_idee.zusammengelegt_mit' => null])
                ->andWhere(['>', 'nexus_idee.created_at', date('Y-m-d H:i:s', time() - self::NEU_TAGE * 86400)])->count();
            $c = Yii::$app->controller;
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('ideenwand') . ($neu > 0 ? ' (' . Texte::t('menue_neu', ['{n}' => $neu]) . ')' : ''),
                'url' => $kreis->createUrl('/nexus-ideen/wand/index'),
                'icon' => 'lightbulb-o',
                'sortOrder' => self::MENUE_KREIS,
                'isActive' => $c !== null && $c->module !== null && $c->module->id === 'nexus-ideen',
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-ideen: Kreis-Menue: ' . $e->getMessage(), 'nexus-ideen');
        }
    }
}
