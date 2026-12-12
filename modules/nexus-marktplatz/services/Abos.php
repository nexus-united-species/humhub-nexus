<?php

namespace nexus\modules\marktplatz\services;

use humhub\modules\user\models\User;
use nexus\modules\marktplatz\models\Abo;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\models\AnzeigeWaehrung;
use nexus\modules\marktplatz\models\Kategorie;
use nexus\modules\marktplatz\models\Waehrung;
use nexus\modules\marktplatz\Module;
use nexus\modules\marktplatz\notifications\NeueAnzeige;
use Throwable;
use Yii;

/**
 * Suchauftraege: aus den aktuellen Filtern der Uebersicht gespeichert; bei jeder NEUEN Anzeige wird geprueft, wen sie
 * interessiert. Gemeldet wird in der Glocke (E-Mail nur, wer es selbst einschaltet). Die eigene Anzeige meldet nie.
 */
class Abos
{
    public static function anlegen(User $ich, array $f): Abo
    {
        if ((int)Abo::find()->where(['user_id' => $ich->id])->count() >= Module::MAX_ABOS) {
            throw new Fehler(sprintf(Texte::t('abo_zu_viele'), Module::MAX_ABOS));
        }
        $abo = new Abo([
            'user_id' => $ich->id,
            'art' => in_array($f['art'] ?? '', [Anzeige::BIETE, Anzeige::SUCHE], true) ? $f['art'] : '',
            'kategorie_id' => isset(Kategorie::alle()[(int)($f['kategorie'] ?? 0)]) ? (int)$f['kategorie'] : null,
            'waehrung_id' => isset(Waehrung::alle()[(int)($f['waehrung'] ?? 0)]) ? (int)$f['waehrung'] : null,
            'wort' => trim(mb_substr((string)($f['q'] ?? ''), 0, 80)),
            'km' => Suche::km($f['km'] ?? Suche::OHNE_GRENZE),
            'erstellt_am' => gmdate('Y-m-d H:i:s'),
        ]);
        $ort = trim(mb_substr((string)($f['ort'] ?? ''), 0, 120));
        if ($ort !== '' && is_numeric($f['lat'] ?? null) && is_numeric($f['lng'] ?? null)) {
            $abo->ort = $ort;
            $abo->lat = (string)round((float)$f['lat'], 2);
            $abo->lng = (string)round((float)$f['lng'], 2);
        }
        $abo->save(false);
        return $abo;
    }

    public static function loeschen(Abo $abo, User $ich): void
    {
        if ((int)$abo->user_id !== (int)$ich->id) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $abo->delete();
    }

    public static function passt(Abo $abo, Anzeige $a, array $waehrungen): bool
    {
        if ($abo->art !== '' && $abo->art !== $a->art) {
            return false;
        }
        if ($abo->kategorie_id !== null && (int)$abo->kategorie_id !== (int)$a->kategorie_id) {
            return false;
        }
        if ($abo->waehrung_id !== null && !in_array((int)$abo->waehrung_id, $waehrungen, true)) {
            return false;
        }
        if ($abo->wort !== '') {
            $text = mb_strtolower($a->titel . ' ' . $a->beschreibung . ' ' . $a->ort);
            foreach (preg_split('/\s+/u', mb_strtolower($abo->wort)) as $wort) {
                if ($wort !== '' && mb_strpos($text, $wort) === false) {
                    return false;
                }
            }
        }
        if ($abo->hatOrt() && (int)$abo->km !== Suche::OHNE_GRENZE) {
            $nah = $a->hatOrt() && Suche::abstand((float)$abo->lat, (float)$abo->lng, (float)$a->lat, (float)$a->lng) <= (int)$abo->km;
            return $nah || (bool)$a->online;
        }
        return true;
    }

    /** @return int[] Konten, deren Suchauftrag zur Anzeige passt (ohne den Menschen, der sie aufgegeben hat) */
    public static function empfaenger(Anzeige $a): array
    {
        $waehrungen = array_map('intval', AnzeigeWaehrung::find()->select('waehrung_id')->where(['anzeige_id' => $a->id])->column());
        $ids = [];
        foreach (Abo::find()->where(['!=', 'user_id', (int)$a->user_id])->all() as $abo) {
            if (!isset($ids[(int)$abo->user_id]) && self::passt($abo, $a, $waehrungen)) {
                $ids[(int)$abo->user_id] = true;
                Abo::updateAllCounters(['gemeldet_n' => 1], ['id' => $abo->id]);
            }
        }
        return array_keys($ids);
    }

    /** Nach dem Aufgeben einer neuen Anzeige; ein Fehler hier darf das Aufgeben nie verhindern */
    public static function melden(Anzeige $a): int
    {
        try {
            if (!$a->laeuft()) {
                return 0;
            }
            $ids = self::empfaenger($a);
            $menschen = $ids === [] ? [] : User::find()->where(['id' => $ids, 'status' => User::STATUS_ENABLED])->all();
            if ($menschen !== []) {
                NeueAnzeige::instance()->from($a->anbieter)->about($a)->sendBulk($menschen);
            }
            return count($menschen);
        } catch (Throwable $e) {
            Yii::error('nexus-marktplatz: Suchauftraege: ' . $e->getMessage(), 'nexus-marktplatz');
            return 0;
        }
    }

    /** Kurzbeschreibung eines Suchauftrags fuer "Meine Anzeigen" */
    public static function beschreibung(Abo $abo): string
    {
        $teile = [];
        $teile[] = Texte::t($abo->art === 'biete' ? 'angebote' : ($abo->art === 'suche' ? 'gesuche' : 'abo_alle'));
        if ($abo->kategorie_id !== null && ($k = Kategorie::alle()[(int)$abo->kategorie_id] ?? null)) {
            $teile[] = $k->anzeige();
        }
        if ($abo->waehrung_id !== null && ($w = Waehrung::alle()[(int)$abo->waehrung_id] ?? null)) {
            $teile[] = $w->anzeige();
        }
        if ($abo->wort !== '') {
            $teile[] = '„' . $abo->wort . '“';
        }
        $teile[] = $abo->hatOrt() && (int)$abo->km !== Suche::OHNE_GRENZE ? sprintf(Texte::t('abo_umkreis'), $abo->km, $abo->ort) : Texte::t('abo_ueberall');
        return implode(' · ', $teile);
    }
}
