<?php

namespace nexus\modules\marktplatz\services;

use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\models\Bild;
use nexus\modules\marktplatz\models\Kategorie;
use nexus\modules\marktplatz\Module;
use Yii;
use yii\helpers\Url;

/**
 * Oeffentliches Schaufenster (Stufe 2): nur Anzeigen, bei denen der Mensch "auch oeffentlich zeigen" angekreuzt hat,
 * und nur, solange sie laufen. Oeffentlich sind: Art, Kategorie, Titel, Text, Zahlungsarten mit Preis, Stadt bzw.
 * "online", VORNAME (aus dem Profil, sonst nichts), Datum, Bilder. Nie: Nachname, Benutzername, Profil, Adresse,
 * Kontakt, Kommentare, genaue Lage. Ausnahme gewerbliche Angebote: Name, Anschrift und E-Mail des Anbieters muessen
 * auch oeffentlich dabeistehen (Anbieterkennzeichnung) -- genau das hat der Mensch beim Aufgeben eingegeben.
 * Antworten geht nur angemeldet: der Link fuehrt ins Portal (Gaeste landen bei Anmelden/Registrieren).
 */
class Oeffentlich
{
    public const MAX = 100;
    public const SPRACHEN = ['de', 'en', 'es', 'ru', 'fr', 'nl', 'el'];

    /** @return Anzeige[] */
    public static function anzeigen(): array
    {
        return Anzeige::find()->where(['oeffentlich' => 1, 'ausgeblendet' => 0])
            ->andWhere(['!=', 'stand', Anzeige::ERLEDIGT])->andWhere(['>=', 'bis', gmdate('Y-m-d')])
            ->with(['bilder', 'kategorie', 'preise', 'anbieter.profile'])
            ->orderBy(['erstellt_am' => SORT_DESC])->limit(self::MAX)->all();
    }

    public static function daten(string $sprache): array
    {
        $vorher = Yii::$app->language;
        Yii::$app->language = in_array($sprache, self::SPRACHEN, true) ? $sprache : 'de';
        try {
            $liste = array_map([self::class, 'anzeige'], self::anzeigen());
            $kategorien = [];
            foreach (Kategorie::aktive() as $k) {
                $kategorien[] = ['id' => (int)$k->id, 'symbol' => $k->symbol, 'name' => $k->name()];
            }
            return [
                'sprache' => Yii::$app->language,
                'stand' => gmdate('c'),
                'anzahl' => count($liste),
                'portal' => Url::to(['/nexus-marktplatz/markt/index'], true),
                'aufgeben' => Url::to(['/nexus-marktplatz/markt/formular'], true),
                'hinweis_bezahlen' => Texte::t('hinweis_bezahlen'),
                'kategorien' => $kategorien,
                'anzeigen' => $liste,
            ];
        } finally {
            Yii::$app->language = $vorher;
        }
    }

    private static function anzeige(Anzeige $a): array
    {
        $profil = $a->anbieter?->profile;
        $annahmen = [];
        foreach ($a->annahmen() as $e) {
            $annahmen[] = ['symbol' => $e['waehrung']->symbol, 'name' => $e['waehrung']->anzeigeName(), 'preis' => $e['waehrung']->preisText($e['preis']),
                'art' => $e['waehrung']->art, 'link' => $e['waehrung']->link];
        }
        return [
            'id' => (int)$a->id,
            'art' => $a->art,
            'art_text' => Texte::t($a->art === Anzeige::BIETE ? 'biete' : 'suche'),
            'titel' => $a->titel,
            'beschreibung' => $a->beschreibung,
            'kategorie' => $a->kategorie ? ['id' => (int)$a->kategorie->id, 'symbol' => $a->kategorie->symbol, 'name' => $a->kategorie->name()] : null,
            'annahmen' => $annahmen,
            'ort' => $a->ort,
            'online' => (bool)$a->online,
            'vorname' => trim((string)($profil->firstname ?? '')),
            'datum' => substr((string)$a->erstellt_am, 0, 10),
            'stand' => $a->stand,
            'bilder' => array_map(fn(Bild $b) => [
                'klein' => Url::to(['/nexus-marktplatz/oeffentlich/bild', 'd' => $b->datei, 'k' => 1], true),
                'gross' => Url::to(['/nexus-marktplatz/oeffentlich/bild', 'd' => $b->datei], true),
            ], $a->bilder),
            'gewerblich' => $a->gewerblich ? ['name' => $a->anbieter_name, 'anschrift' => $a->anbieter_anschrift, 'email' => $a->anbieter_email] : null,
            'hinweis_lebensmittel' => $a->kategorie?->hinweis_lebensmittel ? Texte::t('hinweis_lebensmittel') : null,
            'url' => Url::to(['/nexus-marktplatz/markt/anzeige', 'id' => $a->id], true),
        ];
    }

    /** Bild nur, wenn es zu einer laufenden, oeffentlichen Anzeige gehoert */
    public static function bildErlaubt(string $datei): bool
    {
        return Bild::find()->alias('b')->innerJoin(Anzeige::tableName() . ' a', 'a.id = b.anzeige_id')
            ->where(['b.datei' => $datei, 'a.oeffentlich' => 1, 'a.ausgeblendet' => 0])
            ->andWhere(['!=', 'a.stand', Anzeige::ERLEDIGT])->andWhere(['>=', 'a.bis', gmdate('Y-m-d')])->exists();
    }

    public static function webseiten(): array
    {
        return array_values(array_filter(array_map('strval', (array)(Module::instanz()?->webseiten ?? []))));
    }
}
