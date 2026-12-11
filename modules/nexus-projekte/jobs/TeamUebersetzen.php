<?php

namespace nexus\modules\projekte\jobs;

use humhub\modules\queue\ActiveJob;
use nexus\modules\projekte\models\Team;
use nexus\modules\projekte\services\Uebersetzen;

/** Texte eines Teams nach dem Speichern in alle Sprachen uebersetzen (im Hintergrund, damit Speichern schnell bleibt). */
class TeamUebersetzen extends ActiveJob
{
    public int $teamId = 0;

    public function run()
    {
        $team = Team::findOne($this->teamId);
        if ($team !== null) {
            Uebersetzen::teamVorbereiten($team);
        }
    }
}
