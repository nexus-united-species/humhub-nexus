<?php

namespace nexus\modules\marktplatz\services;

use humhub\helpers\Html;
use nexus\modules\marktplatz\models\Anzeige;

/** Kleine Bausteine, die Liste, Anzeige, Kachel und "Meine" gemeinsam nutzen */
class Darstellung
{
    public static function vorschaubild(Anzeige $a, string $klasse): string
    {
        $bild = $a->titelbild();
        if ($bild === null) {
            $symbol = $a->kategorie?->symbol ?: '🛒';
            return Html::tag('span', Html::encode($symbol), ['class' => $klasse . ' nx-mk-ohne-bild', 'aria-hidden' => 'true']);
        }
        return Html::img($bild->url(true), ['class' => $klasse, 'alt' => '', 'loading' => 'lazy']);
    }

    public static function artMarke(Anzeige $a): string
    {
        $biete = $a->art === Anzeige::BIETE;
        return Html::tag('span', Html::encode(Texte::t($biete ? 'biete' : 'suche')), ['class' => 'nx-mk-art ' . ($biete ? 'nx-mk-biete' : 'nx-mk-suche')]);
    }

    public static function standMarke(Anzeige $a): string
    {
        if ($a->ausgeblendet) {
            return Html::tag('span', Html::encode(Texte::t('ausgeblendet')), ['class' => 'nx-mk-stand nx-mk-stand-aus']);
        }
        if ($a->stand === Anzeige::ERLEDIGT) {
            return Html::tag('span', Html::encode(Texte::t('stand_erledigt')), ['class' => 'nx-mk-stand nx-mk-stand-erledigt']);
        }
        if ($a->abgelaufen()) {
            return Html::tag('span', Html::encode(Texte::t('abgelaufen')), ['class' => 'nx-mk-stand nx-mk-stand-aus']);
        }
        if ($a->stand === Anzeige::RESERVIERT) {
            return Html::tag('span', Html::encode(Texte::t('stand_reserviert')), ['class' => 'nx-mk-stand nx-mk-stand-reserviert']);
        }
        return '';
    }

    /** Wo die Anzeige zu sehen ist: nur im Portal oder auch auf der Webseite */
    public static function sichtMarke(Anzeige $a, bool $kurz = false): string
    {
        $web = (bool)$a->oeffentlich;
        $text = Texte::t($web ? 'sicht_web' : 'sicht_portal');
        return Html::tag('span', Html::encode($kurz ? ($web ? '🌍' : '👥') : $text), [
            'class' => 'nx-mk-sicht ' . ($web ? 'nx-mk-sicht-web' : 'nx-mk-sicht-portal'),
            'title' => $text,
        ]);
    }

    /** Name fuer die Karte in der Uebersicht: bei gewerblichen Anzeigen die Firma, sonst der Anzeigename im Portal */
    public static function anbieterKurz(Anzeige $a): string
    {
        if ($a->gewerblich && trim((string)$a->anbieter_name) !== '') {
            return trim((string)$a->anbieter_name);
        }
        return (string)($a->anbieter?->displayName ?? '');
    }

    public static function kurzOrt(Anzeige $a): string
    {
        $teile = array_filter([$a->ort !== '' ? '📍 ' . $a->ort : '', $a->online ? '🌐 ' . Texte::t('online_kurz') : '']);
        return implode(' · ', $teile);
    }

    /** "20 € · Gradido · Tausch" -- fuer Liste und Kachel */
    public static function annahmeKurz(Anzeige $a): string
    {
        $teile = [];
        foreach ($a->annahmen() as $e) {
            $w = $e['waehrung'];
            $preis = $w->preisText($e['preis']);
            $teile[] = trim($w->symbol . ' ' . ($preis !== '' && $w->art === 'waehrung' ? $preis . ($w->zeichen === '' || mb_stripos($preis, $w->zeichen) === false ? ' ' . $w->anzeigeName() : '') : $w->anzeigeName()));
        }
        return implode(' · ', $teile);
    }

    public static function meldung($meldung): string
    {
        if (!is_array($meldung) || empty($meldung['text'])) {
            return '';
        }
        return Html::tag('div', Html::encode($meldung['text']), [
            'class' => 'alert ' . (!empty($meldung['fehler']) ? 'alert-danger' : 'alert-success') . ' nx-mk-meldung',
            'role' => 'status',
        ]);
    }

    public static function km(?float $km): string
    {
        return $km === null ? '' : '≈ ' . ($km < 10 ? number_format($km, 1, ',', '') : (string)round($km)) . ' km';
    }
}
