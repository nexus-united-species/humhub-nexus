<?php

namespace nexus\modules\agora\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\services\Texte;

/** Agora-Meldung "AbstimmungGestartet" (Uebergabe Abschnitt 11) */
class AbstimmungGestartet extends BaseNotification
{
    public $moduleId = 'nexus-agora';
    public $viewName = 'agora';

    public function category()
    {
        return new AgoraKategorie();
    }

    public function html()
    {
        return $this->satz(true);
    }

    public function getMailSubject()
    {
        return strip_tags($this->satz(false));
    }

    private function satz(bool $html): string
    {
        /** @var Antrag|null $a */
        $a = $this->source;
        if (!$a instanceof Antrag) {
            return '';
        }
        $wer = $this->originator !== null ? $this->originator->displayName : $a->creatorName;
        $f = fn(string $s) => $html ? Html::tag('strong', Html::encode($s)) : $s;
        return Texte::t('n_AbstimmungGestartet', [
            '{wer}' => $f($wer),
            '{titel}' => $f($a->title),
            '{ergebnis}' => $f(Texte::ergebnis($a)),
        ]);
    }
}
