<?php

namespace nexus\modules\finanzen\widgets;

use humhub\components\Widget;
use humhub\helpers\Html;
use nexus\modules\finanzen\assets\BalkenAsset;
use nexus\modules\finanzen\services\Balken;
use nexus\modules\finanzen\services\Geld;
use nexus\modules\finanzen\services\Texte;
use Yii;
use yii\helpers\Url;

/**
 * Schmale Leiste direkt unter der Navigation, auf jeder Seite und auch am Handy im Hochformat sichtbar
 * (die rechte Spalte blendet HumHub dort aus). Bewusst ruhig: eine Zeile, ein Klick fuehrt zur Ampel,
 * ein Kreuz blendet sie fuer den Rest des Tages aus (nur in diesem Browser gemerkt).
 */
class Spendenbalken extends Widget
{
    public function run()
    {
        $z = Balken::zahlen();
        if ($z['ziel'] <= 0) {
            return '';
        }
        BalkenAsset::register($this->view);
        $name = static fn(string $monat): string => self::gross(Yii::$app->formatter->asDate($monat . '-01', 'LLLL'));
        $text = sprintf(Texte::t('balken_text'), $name($z['monat']), Geld::zeigen($z['eingegangen']), Geld::zeigen($z['ziel']));
        $zusatz = [];
        if ($z['noch'] > 0) {
            $zusatz[] = sprintf(Texte::t('balken_noch'), Geld::zeigen($z['noch']));
        }
        // In der ersten Monatshaelfte den Vormonat dazu -- sonst saehe man Anfang des Monats nur einen leeren Balken
        if ((int)date('j') <= 15 && $z['vormonat_eingegangen'] > 0) {
            $zusatz[] = sprintf(Texte::t('balken_vormonat'), $name($z['vormonat']), Geld::zeigen($z['vormonat_eingegangen']));
        }
        return Html::tag('div',
            Html::a(
                Html::tag('span', '🌱', ['class' => 'nx-fb-symbol', 'aria-hidden' => 'true'])
                . Html::tag('span', Html::tag('strong', Html::encode($text))
                    . ($zusatz ? Html::tag('span', ' · ' . Html::encode(implode(' · ', $zusatz)), ['class' => 'nx-fb-zusatz']) : ''),
                    ['class' => 'nx-fb-text'])
                . Html::tag('span', Html::tag('span', '', ['class' => 'nx-fb-fuellung']), ['class' => 'nx-fb-spur', 'aria-hidden' => 'true'])
                . Html::tag('span', Html::encode(Texte::t('balken_mehr')), ['class' => 'nx-fb-mehr']),
                Url::to(['/nexus-finanzen/ampel/index']),
                ['class' => 'nx-fb-link', 'title' => implode(' · ', array_merge([$text], $zusatz))]
            )
            . Html::button('×', ['class' => 'nx-fb-zu', 'type' => 'button', 'title' => Texte::t('balken_zu'), 'aria-label' => Texte::t('balken_zu')]),
            ['id' => 'nx-fin-balken', 'class' => 'nx-fin-balken', 'role' => 'region', 'aria-label' => Texte::t('balken_aria'),
                'data-prozent' => $z['prozent']]
        );
    }

    private static function gross(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }
}
