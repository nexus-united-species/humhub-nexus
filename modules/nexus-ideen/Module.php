<?php

namespace nexus\modules\ideen;

use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\components\ContentContainerModule;
use humhub\modules\space\models\Space;
use nexus\modules\ideen\models\Gruppe;
use nexus\modules\ideen\models\Idee;
use nexus\modules\ideen\services\Texte;

/**
 * Ideenwand (seit 15.12.2026, Wunsch aus dem Meeting vom 14.12.2026): Jeder im Kreis haengt Ideen als Zettel auf,
 * alle besprechen sie direkt am Zettel (Kommentare, Gefaellt mir, Reaktionen). Die Kreisleitung ordnet die Zettel
 * in Gruppen, legt aehnliche zusammen und macht aus einer Idee eine Karte auf der Projekt-Tafel.
 *
 * Bewusst eine Pinnwand (Zettel in Gruppen untereinander) und keine freie Zeichenflaeche: Die meisten nutzen das
 * Portal am Handy (Josh, 15.12.2026).
 */
class Module extends ContentContainerModule
{
    public static function instanz(): ?self
    {
        $modul = \Yii::$app->getModule('nexus-ideen');
        return $modul instanceof self ? $modul : null;
    }

    public function getName()
    {
        return 'N.E.X.U.S. Ideenwand';
    }

    public function getDescription()
    {
        return 'Idea wall for spaces: pin ideas as notes, discuss them, sort them and turn them into project cards.';
    }

    public function getContentContainerTypes()
    {
        return [Space::class];
    }

    public function getContentContainerName(ContentContainerActiveRecord $container)
    {
        return Texte::t('ideenwand');
    }

    public function getContentContainerDescription(ContentContainerActiveRecord $container)
    {
        return Texte::t('modul_beschreibung');
    }

    public function disableContentContainer(ContentContainerActiveRecord $container)
    {
        parent::disableContentContainer($container);
        foreach (Idee::find()->where(['kreis_id' => $container->id])->all() as $idee) {
            $idee->hardDelete();
        }
        Gruppe::deleteAll(['kreis_id' => $container->id]);
    }

    public static function istAn(Space $kreis): bool
    {
        return $kreis->moduleManager->isEnabled('nexus-ideen');
    }
}
