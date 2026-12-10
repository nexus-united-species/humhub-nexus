<?php

namespace nexus\modules\agora\widgets;

use humhub\components\Widget;
use humhub\modules\user\models\User;
use nexus\modules\agora\assets\AgoraAsset;
use nexus\modules\agora\services\Buergen;
use Yii;

/** Kasten in der Seitenleiste des Profils: "Persoenlich getroffen? Bestaetigen" (nicht auf dem eigenen Profil). */
class BuergschaftKnopf extends Widget
{
    /** @var User */
    public $user;

    public function run()
    {
        $ich = Yii::$app->user->getIdentity();
        if (!$this->user instanceof User || $ich === null) {
            return '';
        }
        AgoraAsset::register($this->view);
        return $this->render('buergschaftKnopf', [
            'person' => $this->user,
            'eigenes' => (int)$ich->id === (int)$this->user->id,
            'bestaetigt' => Buergen::hatBestaetigt((int)$ich->id, (int)$this->user->id),
            'anzahl' => count(array_unique(Buergen::buergenVon((int)$this->user->id))),
        ]);
    }
}
