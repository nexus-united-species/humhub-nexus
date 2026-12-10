<?php

namespace nexus\modules\marktplatz\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\services\Texte;

/** "Neue Anzeige passt zu deinem Suchauftrag" */
class NeueAnzeige extends BaseNotification
{
    public $moduleId = 'nexus-marktplatz';
    public $viewName = 'markt';

    public function category()
    {
        return new MarktKategorie();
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
        $a = $this->source;
        if (!$a instanceof Anzeige) {
            return '';
        }
        $f = fn(string $s) => $html ? Html::tag('strong', Html::encode($s)) : $s;
        return strtr(Texte::t('n_neue_anzeige'), [
            '{art}' => Texte::t($a->art === Anzeige::BIETE ? 'biete' : 'suche'),
            '{titel}' => $f($a->titel),
            '{ort}' => $a->ort !== '' ? $a->ort : Texte::t('online_kurz'),
        ]);
    }
}
