<?php

namespace nexus\modules\marktplatz\services;

use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\models\AnzeigeWaehrung;

/**
 * Laufende Anzeigen mit Filtern. Die Umkreissuche rechnet in PHP (Luftlinie): bei einigen hundert Anzeigen
 * schneller gebaut als eine Geo-Abfrage und ohne Zusatz in der Datenbank.
 */
class Suche
{
    public const UMKREISE = [10, 25, 50, 100, 250];
    /** 0 = ohne Entfernungsgrenze (Vorgabe): mit Ort nur nach Naehe sortiert */
    public const OHNE_GRENZE = 0;
    private const HOECHSTENS = 500;

    /**
     * @param array{q?: string, art?: string, kategorie?: int, waehrung?: int, kreis?: int, online?: bool, lat?: float, lng?: float, km?: int} $f
     * @return array<int, array{anzeige: Anzeige, km: float|null}>
     */
    /** Erlaubter Umkreis aus einer Eingabe; alles Unbekannte = ohne Grenze */
    public static function km($wert): int
    {
        return in_array((int)$wert, self::UMKREISE, true) ? (int)$wert : self::OHNE_GRENZE;
    }

    public static function liste(array $f): array
    {
        $q = Anzeige::find()->alias('a')
            ->where(['a.ausgeblendet' => 0])
            ->andWhere(['!=', 'a.stand', Anzeige::ERLEDIGT])
            ->andWhere(['>=', 'a.bis', gmdate('Y-m-d')])
            ->with(['bilder', 'kategorie', 'preise', 'anbieter'])
            ->orderBy(['a.erstellt_am' => SORT_DESC])
            ->limit(self::HOECHSTENS);
        if (in_array($f['art'] ?? '', [Anzeige::BIETE, Anzeige::SUCHE], true)) {
            $q->andWhere(['a.art' => $f['art']]);
        }
        if (!empty($f['kategorie'])) {
            $q->andWhere(['a.kategorie_id' => (int)$f['kategorie']]);
        }
        if (!empty($f['kreis'])) {
            $q->andWhere(['a.ortskreis_id' => (int)$f['kreis']]);
        }
        if (!empty($f['waehrung'])) {
            $q->andWhere(['a.id' => AnzeigeWaehrung::find()->select('anzeige_id')->where(['waehrung_id' => (int)$f['waehrung']])]);
        }
        $text = trim((string)($f['q'] ?? ''));
        if ($text !== '') {
            foreach (array_slice(preg_split('/\s+/u', $text), 0, 6) as $wort) {
                $q->andWhere(['or', ['like', 'a.titel', $wort], ['like', 'a.beschreibung', $wort], ['like', 'a.ort', $wort]]);
            }
        }
        $nahe = isset($f['lat'], $f['lng']) && is_numeric($f['lat']) && is_numeric($f['lng']);
        $km = self::km($f['km'] ?? self::OHNE_GRENZE);
        $ergebnis = [];
        foreach ($q->all() as $a) {
            $abstand = $nahe && $a->hatOrt() ? self::abstand((float)$f['lat'], (float)$f['lng'], (float)$a->lat, (float)$a->lng) : null;
            if ($nahe && $km !== self::OHNE_GRENZE && !($abstand !== null && $abstand <= $km) && !$a->online) {
                continue;
            }
            $ergebnis[] = ['anzeige' => $a, 'km' => $abstand];
        }
        if ($nahe) {
            usort($ergebnis, fn($x, $y) => ($x['km'] ?? PHP_INT_MAX) <=> ($y['km'] ?? PHP_INT_MAX));
        }
        return $ergebnis;
    }

    /** Luftlinie in km (Haversine) */
    public static function abstand(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($h)));
    }

    /** Laufende Anzeigen fuer die Kachel: neueste zuerst, mit Bild bevorzugt */
    public static function fuerKachel(int $anzahl): array
    {
        $liste = array_map(fn($e) => $e['anzeige'], self::liste([]));
        usort($liste, fn(Anzeige $x, Anzeige $y) => [$y->titelbild() !== null, $y->erstellt_am] <=> [$x->titelbild() !== null, $x->erstellt_am]);
        return array_slice($liste, 0, $anzahl);
    }

    public static function anzahlImKreis(int $kreisId): int
    {
        return (int)Anzeige::find()->where(['ortskreis_id' => $kreisId, 'ausgeblendet' => 0])
            ->andWhere(['!=', 'stand', Anzeige::ERLEDIGT])->andWhere(['>=', 'bis', gmdate('Y-m-d')])->count();
    }
}
