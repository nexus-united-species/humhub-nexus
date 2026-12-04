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
        $name = static fn(string $monat): string => self::monatsname($monat);
        $euro = static fn(int $cent): string => Geld::zeigen((int)round($cent / 100) * 100); // im Balken ganze Euro
        $text = sprintf(Texte::t('balken_text'), $name($z['monat']), $euro($z['eingegangen']), $euro($z['ziel']));
        $zusatz = [];
        if ($z['noch'] > 0) {
            $zusatz[] = sprintf(Texte::t('balken_noch'), $euro($z['noch']));
        }
        // In der ersten Monatshaelfte den Vormonat dazu -- sonst saehe man Anfang des Monats nur einen leeren Balken
        if ((int)date('j') <= 15 && $z['vormonat_eingegangen'] > 0) {
            $zusatz[] = sprintf(Texte::t('balken_vormonat'), $name($z['vormonat']), $euro($z['vormonat_eingegangen']));
        }
        return Html::tag('div',
            Html::a(
                Html::tag('span', '🌱', ['class' => 'nx-fb-symbol', 'aria-hidden' => 'true'])
                // Wofuer der Streifen ist, steht vorn: lang am Bildschirm, kurz am Handy
                . Html::tag('span', Html::encode(Texte::t('balken_titel')), ['class' => 'nx-fb-titel nx-fb-lang'])
                . Html::tag('span', Html::encode(Texte::t('balken_titel_kurz')), ['class' => 'nx-fb-titel nx-fb-kurz'])
                // Am Handy nur die Zahlen ("69 € / 2.712 €"), sonst wird die Zeile abgeschnitten
                . Html::tag('strong', Html::encode($euro($z['eingegangen']) . ' / ' . $euro($z['ziel'])), ['class' => 'nx-fb-zahlen nx-fb-kurz'])
                . Html::tag('span', Html::tag('strong', Html::encode($text))
                    . ($zusatz ? Html::tag('span', ' · ' . Html::encode(implode(' · ', $zusatz)), ['class' => 'nx-fb-zusatz']) : ''),
                    ['class' => 'nx-fb-text nx-fb-lang'])
                . Html::tag('span', Html::tag('span', '', ['class' => 'nx-fb-fuellung']), ['class' => 'nx-fb-spur', 'aria-hidden' => 'true'])
                . Html::tag('span', Html::encode(Texte::t('balken_mehr')), ['class' => 'nx-fb-mehr']),
                Url::to(['/nexus-finanzen/ampel/index']),
                ['class' => 'nx-fb-link', 'title' => Texte::t('balken_titel') . ' – ' . implode(' · ', array_merge([$text], $zusatz))]
            )
            . Html::button('×', ['class' => 'nx-fb-zu', 'type' => 'button', 'title' => Texte::t('balken_zu'), 'aria-label' => Texte::t('balken_zu')]),
            ['id' => 'nx-fin-balken', 'class' => 'nx-fin-balken', 'role' => 'region', 'aria-label' => Texte::t('balken_aria'),
                'data-prozent' => $z['prozent']]
        );
    }

    /** Monatsname in der Sprache der Person ("Dezember", "december", "Δεκέμβριος"), gross geschrieben */
    private static function monatsname(string $monat): string
    {
        $f = new \IntlDateFormatter((string)Yii::$app->language, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE,
            'Europe/Berlin', null, 'LLLL');
        $text = (string)$f->format(new \DateTime($monat . '-15 12:00:00', new \DateTimeZone('Europe/Berlin')));
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }
}
