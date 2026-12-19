<?php

namespace nexus\modules\orientierung\services;

use humhub\modules\linklist\models\Category;

/**
 * Fasst Kategorien einer Linkliste zu Hauptthemen zusammen. Die Linkliste kennt nur eine Ebene; Unterrubriken heissen
 * deshalb "Hauptthema – Unterrubrik". Alle Kategorien mit demselben Teil vor dem Trenner bilden eine Gruppe; die
 * Kategorie, die genau so heisst wie das Hauptthema, erscheint darin als "Allgemein" an erster Stelle. Kategorien
 * ohne Unterrubriken bleiben einzeln stehen. Die Reihenfolge folgt der ersten Kategorie jeder Gruppe.
 */
class Rubriken
{
    public const TRENNER = ' – ';

    /**
     * @param Category[] $kategorien in Anzeige-Reihenfolge
     * @return list<array{art:string, kategorie?:Category, titel?:string, beschreibung?:string, schluessel?:string,
     *     eintraege?:list<array{kategorie:Category, name:string}>}>
     */
    public static function gruppieren(array $kategorien): array
    {
        $gruppen = [];
        foreach ($kategorien as $k) {
            $titel = (string)$k->title;
            $pos = mb_strpos($titel, self::TRENNER);
            $haupt = $pos === false ? trim($titel) : trim(mb_substr($titel, 0, $pos));
            $unter = $pos === false ? null : trim(mb_substr($titel, $pos + mb_strlen(self::TRENNER)));
            $gruppen[$haupt][] = ['kategorie' => $k, 'unter' => $unter];
        }

        $ergebnis = [];
        foreach ($gruppen as $haupt => $glieder) {
            $hatUnter = array_filter($glieder, fn($g) => $g['unter'] !== null && $g['unter'] !== '') !== [];
            if (!$hatUnter) {
                foreach ($glieder as $g) {
                    $ergebnis[] = ['art' => 'einzeln', 'kategorie' => $g['kategorie']];
                }
                continue;
            }
            // Die Kategorie des Hauptthemas selbst zuerst, als "Allgemein"
            usort($glieder, fn($a, $b) => ($a['unter'] === null ? 0 : 1) <=> ($b['unter'] === null ? 0 : 1));
            $beschreibung = '';
            $eintraege = [];
            foreach ($glieder as $g) {
                if ($g['unter'] === null && $beschreibung === '') {
                    $beschreibung = (string)$g['kategorie']->description;
                }
                $eintraege[] = ['kategorie' => $g['kategorie'], 'name' => $g['unter'] ?? Texte::t('ll_allgemein')];
            }
            $ergebnis[] = [
                'art' => 'gruppe',
                'titel' => (string)$haupt,
                'beschreibung' => $beschreibung,
                'schluessel' => 'g' . (int)$glieder[0]['kategorie']->id,
                'eintraege' => $eintraege,
            ];
        }
        return $ergebnis;
    }
}
