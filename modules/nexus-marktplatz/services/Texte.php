<?php

namespace nexus\modules\marktplatz\services;

use Yii;

/**
 * Oberflaechentexte (DE/EN/ES/RU/FR/NL/EL) -- feste Tabellen wie in den anderen N.E.X.U.S.-Modulen.
 * Fehlt eine Sprache, gilt Englisch; fehlt ein Text dort, Deutsch.
 * Platzhalter: %s / %d (sprintf), {titel} {datum} {grund} (Nachrichten).
 */
class Texte
{
    public const TEXTE = [
        'de' => [
            'menue' => 'Marktplatz',
            'titel' => 'Marktplatz',
            'unterzeile' => 'Biete und suche, was das Leben reicher macht: Dinge, Hilfe, Wissen, Räume, Mitfahrten, Lebensmittel – mit Euro, Gemeinschaftswährungen, Tausch oder geschenkt.',
            'reiter_alle' => 'Alle Anzeigen',
            'reiter_meine' => 'Meine Anzeigen & Merkliste',
            'reiter_verwaltung' => 'Verwaltung',
            'aufgeben' => 'Anzeige aufgeben',
            'anzeige' => 'Anzeige',
            'biete' => 'Biete',
            'suche' => 'Suche',
            'alle' => 'Alle',
            'angebote' => '🎁 Angebote',
            'gesuche' => '🔍 Gesuche',
            'art' => 'Art der Anzeige',
            'suchen' => 'Suchen',
            'suchen_platzhalter' => 'Was suchst du? z. B. Fahrrad, Gartenhilfe, Honig …',
            'kategorie' => 'Kategorie',
            'alle_kategorien' => 'Alle Kategorien',
            'annahme' => 'Zahlungsart',
            'alle_waehrungen' => 'Alle Zahlungsarten',
            'in_der_naehe' => 'In der Nähe von … (Ort)',
            'umkreis' => 'Umkreis',
            'umkreis_km' => 'bis %d km',
            'umkreis_alle' => 'ohne Entfernungsgrenze',
            'ort_keine' => 'Kein passender Ort gefunden. Versuch es mit dem Namen einer Stadt oder Gemeinde.',
            'ort_fehler' => 'Die Ortssuche ist gerade nicht erreichbar. Bitte später noch einmal versuchen.',
            'anzahl' => '%d Anzeigen',
            'anzahl_eins' => '%d Anzeige',
            'filter_weg' => 'Filter zurücksetzen',
            'ansicht_liste' => 'Liste',
            'ansicht_karte' => 'Karte',
            'kartenquelle' => 'Kartendaten',
            'ohne_ort_n' => '%d Anzeigen ohne Ort (nur online) sind auf der Karte nicht zu sehen.',
            'leer' => 'Noch ist der Marktplatz leer. Sei die erste Person, die etwas anbietet oder sucht!',
            'leer_filter' => 'Dazu gibt es gerade keine Anzeige. Versuch es mit anderen Filtern – oder gib selbst eine Suchanzeige auf.',
            'aus_kreis' => 'Anzeigen aus dem Kreis „%s“',
            'alle_zeigen' => 'alle Anzeigen zeigen',
            'fusshinweis' => 'Der Marktplatz bringt Menschen zusammen. Bezahlt wird direkt zwischen euch – über das Portal läuft kein Geld, und N.E.X.U.S. ist nicht Vertragspartner.',
            'online_kurz' => 'online / Versand',
            'zur_uebersicht' => 'Zur Übersicht',
            'ausgeblendet' => 'Ausgeblendet',
            'ausgeblendet_titel' => 'Diese Anzeige ist ausgeblendet und für andere nicht sichtbar.',
            'grund' => 'Grund',
            'abgelaufen' => 'Abgelaufen',
            'abgelaufen_hinweis' => 'Diese Anzeige ist abgelaufen und für andere nicht mehr sichtbar. Mit „Verlängern“ ist sie wieder da.',
            'stand' => 'Stand',
            'stand_verfuegbar' => 'Verfügbar',
            'stand_reserviert' => 'Reserviert',
            'stand_erledigt' => 'Erledigt',
            'bild_n' => 'Bild %d zeigen',
            'annahme_biete' => 'Ich nehme an:',
            'annahme_suche' => 'Ich biete dafür:',
            'was_ist_das' => 'Was ist das?',
            'wo' => 'Wo',
            'laeuft_bis' => 'Läuft bis',
            'auch_im_kreis' => 'Auch im Kreis',
            'vertrauen_null' => 'Noch von niemandem persönlich bestätigt',
            'vertrauen_eins' => 'Von %d Mitgestalter persönlich getroffen',
            'vertrauen_n' => 'Von %d Mitgestaltern persönlich getroffen',
            'vertrauen_hilfe' => 'Persönlich getroffen = vor Ort oder in einem Video-Call gesehen und gesprochen. Bestätigen kannst du im Profil eines Menschen.',
            'gewerblich_angebot' => 'Gewerbliches Angebot',
            'nachricht_schreiben' => 'Nachricht schreiben',
            'nachricht_betreff' => 'Marktplatz',
            'merken' => 'Merken',
            'gemerkt' => 'Gemerkt',
            'tr_knopf' => 'In meine Sprache übersetzen',
            'tr_original' => 'Original zeigen',
            'tr_laeuft' => 'Wird übersetzt …',
            'tr_fehler' => 'Die Übersetzung hat gerade nicht geklappt. Bitte später noch einmal versuchen.',
            'beschreibung' => 'Beschreibung',
            'hinweis_lebensmittel' => 'Für Herkunft, Frische und Kennzeichnung von Lebensmitteln ist der Anbieter verantwortlich.',
            'hinweis_bezahlen' => 'Bezahlt wird direkt zwischen euch – über das Portal läuft kein Geld. Sprecht vorher ab, wie und womit.',
            'deine_anzeige' => 'Deine Anzeige',
            'moderation' => 'Moderation',
            'bearbeiten' => 'Bearbeiten',
            'speichern' => 'Speichern',
            'verlaengern_um' => 'Um %d Tage verlängern',
            'loeschen' => 'Löschen',
            'loeschen_frage' => 'Diese Anzeige wirklich löschen? Das lässt sich nicht rückgängig machen.',
            'einblenden' => 'Wieder einblenden',
            'ausblenden' => 'Ausblenden',
            'ausblenden_grund' => 'Grund (der Mensch bekommt ihn als Nachricht)',
            'melden' => 'Anzeige melden',
            'melden_grund' => 'Was stimmt mit dieser Anzeige nicht?',
            'melden_senden' => 'Meldung senden',
            'kommentare' => 'Fragen & Rückmeldungen',
            'kommentare_hilfe' => 'Frag hier öffentlich nach – oder erzähl nach dem Tausch, wie es war. Persönliches lieber per Nachricht.',
            'f_was' => 'Was möchtest du?',
            'f_biete' => 'Ich biete etwas an',
            'f_suche' => 'Ich suche etwas',
            'bitte_waehlen' => '– bitte wählen –',
            'f_titel' => 'Überschrift',
            'f_titel_beispiel' => 'z. B. „Kinderfahrrad 20 Zoll“ oder „Suche Hilfe beim Holzhacken“',
            'f_text_beispiel' => 'Beschreib in Ruhe: Was ist es, in welchem Zustand, wann und wie kann man es bekommen?',
            'f_bilder' => 'Bilder',
            'f_bild_weg' => 'entfernen',
            'f_bilder_hilfe' => 'Bis zu %d Fotos (JPG, PNG, WebP, GIF). Das erste Bild erscheint in der Übersicht.',
            'f_annahme' => 'Ich nehme an / ich biete dafür',
            'f_annahme_hilfe' => 'Hake alles an, was für dich in Frage kommt. Einen Preis kannst du je Zahlungsart angeben – oder frei lassen („Preis nach Absprache“).',
            'preis' => 'Preis',
            'preis_platzhalter' => 'Preis, z. B. 20 – oder leer lassen',
            'preis_platzhalter_zeit' => 'z. B. 2 Std.',
            'preis_platzhalter_tausch' => 'Wogegen? z. B. „gegen Gemüse“',
            'f_ort' => 'Ort',
            'f_ort_beispiel' => 'z. B. Würzburg',
            'f_ort_suchen' => 'Ort auf der Karte finden',
            'f_ort_hilfe' => 'Nur die Stadt oder Gemeinde – nie deine Adresse. Mit „Ort auf der Karte finden“ erscheint die Anzeige auch auf der Karte und in der Umkreissuche.',
            'f_ort_hilfe_ohne' => 'Nur die Stadt oder Gemeinde – nie deine Adresse.',
            'f_online' => 'Geht auch online oder per Versand',
            'f_ortskreis' => 'Auch in meinem Orts-Kreis zeigen',
            'f_ortskreis_keiner' => '– nein, nur im Marktplatz –',
            'f_ortskreis_hilfe' => 'Die Anzeige erscheint dann zusätzlich im Reiter „Marktplatz“ dieses Kreises.',
            'f_mehr' => 'Laufzeit und weitere Angaben',
            'f_laufzeit' => 'Wie lange soll die Anzeige laufen?',
            'tage_n' => '%d Tage',
            'f_laufzeit_neu' => 'Laufzeit neu festlegen (läuft bisher bis %s)',
            'f_gewerblich' => 'Das ist ein gewerbliches Angebot',
            'f_gewerblich_hilfe' => 'Wer gewerblich anbietet, muss sagen, wer er ist. Diese Angaben stehen für alle sichtbar an der Anzeige.',
            'f_anbieter_name' => 'Name oder Firma',
            'f_anbieter_anschrift' => 'Anschrift',
            'f_anbieter_email' => 'E-Mail-Adresse',
            'f_oeffentlich' => 'Auch im öffentlichen Schaufenster zeigen (kommt bald)',
            'f_oeffentlich_hilfe' => 'Dann können auch Gäste ohne Konto die Anzeige sehen – mit Vorname und Ort, nie mit Adresse oder Kontakt. Antworten können nur angemeldete Mitgestalter.',
            'f_aufgeben' => 'Anzeige veröffentlichen',
            'f_wird_gespeichert' => 'Wird gespeichert …',
            'abbrechen' => 'Abbrechen',
            'meine_anzeigen' => 'Meine Anzeigen',
            'meine_leer' => 'Du hast noch keine Anzeige aufgegeben.',
            'merkliste' => 'Merkliste',
            'merkliste_leer' => 'Noch nichts gemerkt. Mit „☆ Merken“ an einer Anzeige landet sie hier.',
            'kachel_titel' => 'Neu auf dem Marktplatz',
            'kachel_leer' => 'Der Marktplatz ist offen! Biete an, was du teilen möchtest, oder such, was du brauchst.',
            'kachel_alle' => 'Alle Anzeigen',
            'aufgegeben' => 'Deine Anzeige ist online. Danke fürs Teilen!',
            'gespeichert' => 'Gespeichert.',
            'stand_gesetzt' => 'Stand geändert.',
            'verlaengert' => 'Verlängert – die Anzeige läuft jetzt bis %s.',
            'geloescht' => 'Die Anzeige ist gelöscht.',
            'gemeldet' => 'Danke! Das Community-Team schaut sich die Anzeige an.',
            'ausgeblendet_ok' => 'Die Anzeige ist ausgeblendet; der Mensch hat eine Nachricht mit dem Grund bekommen.',
            'eingeblendet_ok' => 'Die Anzeige ist wieder sichtbar.',
            'meldung_erledigt_ok' => 'Meldung als erledigt markiert.',
            'nicht_eingestellt' => 'Der Marktplatz ist noch nicht eingerichtet (Einstellung „kreis“ fehlt).',
            'nicht_gefunden' => 'Diese Anzeige gibt es nicht (mehr).',
            'keine_rechte' => 'Das darfst du hier nicht.',
            'annahme_pflicht' => 'Bitte wähle mindestens eine Zahlungsart (z. B. Euro, Tausch oder Verschenken).',
            'kategorie_aus' => 'Diese Kategorie gibt es nicht mehr. Bitte wähle eine andere.',
            'zu_viele_bilder' => 'Höchstens %d Bilder je Anzeige.',
            'bild_ungueltig' => '„%s“ ist kein unterstütztes Bild (JPG, PNG, WebP, GIF, höchstens 15 MB).',
            'gewerblich_pflicht' => 'Bei gewerblichen Angeboten bitte Name, Anschrift und E-Mail angeben.',
            'ort_pflicht' => 'Bitte gib einen Ort an – oder hake „Geht auch online oder per Versand“ an.',
            'melden_grund_pflicht' => 'Bitte schreib kurz, was nicht stimmt.',
            'ausblenden_grund_pflicht' => 'Bitte gib einen Grund an – der Mensch bekommt ihn als Nachricht.',
            'name_pflicht' => 'Bitte einen Namen angeben.',
            'v_meldungen' => 'Gemeldete Anzeigen',
            'v_keine_meldungen' => 'Keine offenen Meldungen.',
            'v_erledigt' => 'Erledigt',
            'v_meldung_hilfe' => 'Zum Ausblenden die Anzeige öffnen.',
            'v_ausgeblendet' => 'Ausgeblendete Anzeigen',
            'v_keine_ausgeblendet' => 'Keine.',
            'v_waehrungen' => 'Zahlungsarten und Währungen',
            'v_waehrungen_hilfe' => 'Was hier steht, können Menschen bei ihren Anzeigen ankreuzen. Neue Währung (z. B. Bitcoin) unten anlegen. Löschen geht nicht, weil Anzeigen sie nutzen – „aktiv“ ausschalten blendet sie für neue Anzeigen aus.',
            'v_neue_waehrung' => 'Neue Zahlungsart anlegen',
            'v_symbol' => 'Symbol',
            'v_name' => 'Name',
            'v_zeichen' => 'Kürzel',
            'v_art' => 'Art',
            'v_beschreibung' => 'Kurze Erklärung',
            'v_link' => 'Link „Was ist das?“',
            'v_sortierung' => 'Reihenfolge',
            'v_aktiv' => 'aktiv',
            'v_aus' => 'abgeschaltet',
            'v_anlegen' => 'Anlegen',
            'art_waehrung' => 'Währung',
            'art_tausch' => 'Tausch',
            'art_zeit' => 'Zeit',
            'art_geschenk' => 'Verschenken (ohne Preis)',
            'v_kategorien' => 'Kategorien',
            'v_kategorien_hilfe' => 'Ein geänderter Name gilt für alle Sprachen. Abgeschaltete Kategorien behalten ihre Anzeigen.',
            'v_neue_kategorie' => 'Neue Kategorie',
            'v_lebensmittel' => 'Lebensmittel-Hinweis',
            'n_laeuft_ab' => "Deine Marktplatz-Anzeige „{titel}“ läuft am {datum} ab.\n\nIst sie noch aktuell? Unter „Meine Anzeigen“ kannst du sie mit einem Klick um 30 Tage verlängern – oder als erledigt markieren.",
            'n_gemeldet' => "Eine Marktplatz-Anzeige wurde gemeldet: „{titel}“.\n\nBitte schau sie dir in der Marktplatz-Verwaltung an.",
            'n_ausgeblendet' => "Deine Marktplatz-Anzeige „{titel}“ wurde vom Community-Team ausgeblendet.\n\nGrund: {grund}\n\nWenn du Fragen hast, schreib der Person direkt.",
            'n_geloescht' => "Deine Marktplatz-Anzeige „{titel}“ wurde vom Community-Team gelöscht.",
        ],
    ];

    public static function sprache(): string
    {
        $code = strtolower(explode('-', (string)Yii::$app->language)[0]);
        return isset(self::alle()[$code]) ? $code : 'en';
    }

    public static function t(string $schluessel): string
    {
        return self::in(self::sprache(), $schluessel);
    }

    public static function in(string $sprache, string $schluessel): string
    {
        $alle = self::alle();
        $sprache = strtolower(explode('-', $sprache)[0]);
        return $alle[$sprache][$schluessel] ?? $alle['en'][$schluessel] ?? $alle['de'][$schluessel] ?? $schluessel;
    }

    /** @return array<string, array<string, string>> */
    private static function alle(): array
    {
        static $alle = null;
        if ($alle === null) {
            $alle = self::TEXTE + TexteUebersetzt::TEXTE;
            foreach (TexteStufe2::TEXTE as $sprache => $texte) {
                $alle[$sprache] = $texte + ($alle[$sprache] ?? []);
            }
        }
        return $alle;
    }

    public static function datum(?string $datum): string
    {
        return $datum ? Yii::$app->formatter->asDate($datum, 'medium') : '';
    }

    public static function zeit(?string $datum): string
    {
        return $datum ? Yii::$app->formatter->asDate($datum, 'php:d.m.Y H:i') : '';
    }
}
