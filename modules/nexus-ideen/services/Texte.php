<?php

namespace nexus\modules\ideen\services;

use Yii;

/**
 * Texte der Ideenwand, Anrede "du". Deutsch hier, die uebrigen sechs Portalsprachen in TexteUebersetzt.
 * Fehlt ein Text: Englisch, dann Deutsch.
 */
class Texte
{
    private const DE = [
        'ideenwand' => 'Ideenwand',
        'modul_beschreibung' => 'Ideen als Zettel sammeln, gemeinsam besprechen und die guten auf die Projekt-Tafel bringen.',
        'idee' => 'Idee',
        'menue_neu' => '{n} neu',
        'nur_im_kreis' => 'Die Ideenwand ist nur für die Mitgestalter dieses Kreises sichtbar.',
        'untertitel' => 'Häng deine Idee als Zettel auf. Alle im Kreis sehen sie und können direkt darunter mitreden.',
        'aufhaengen' => 'Idee aufhängen',
        'aufhaengen_knopf' => 'Aufhängen',
        'gruppen_ordnen' => 'Gruppen ordnen',
        'leer' => 'Hier hängt noch keine Idee. Häng die erste auf!',
        'gruppe_leer' => 'Hier hängt gerade nichts.',
        'gruppe_neu' => 'Neu',
        'gruppe_besprechen' => 'Wird besprochen',
        'gruppe_umsetzen' => 'Umsetzen',
        'gruppe_geparkt' => 'Geparkt',
        'auf_tafel' => 'Auf der Projekt-Tafel',
        'gefaellt' => 'Gefällt mir',
        'kommentare' => 'Kommentare',
        'zur_wand' => 'Zur Ideenwand',
        'ist_zusammengelegt' => 'Diese Idee wurde zusammengelegt mit:',
        'trennen' => 'Wieder trennen',
        'von' => 'von {name}',
        'geaendert' => 'geändert',
        'tr_knopf' => 'In meine Sprache übersetzen',
        'tr_original' => 'Original zeigen',
        'tr_laeuft' => 'Wird übersetzt …',
        'tr_fehler' => 'Die Übersetzung hat gerade nicht geklappt. Versuch es bitte gleich noch einmal.',
        'dazu_gehoeren' => 'Hier zusammengelegt:',
        'aendern' => 'Ändern',
        'loeschen' => 'Löschen',
        'f_loeschen' => 'Diesen Zettel wirklich löschen? Die Kommentare verschwinden mit.',
        'ordnen' => 'Ordnen (Kreisleitung)',
        'gruppe' => 'Gruppe',
        'speichern' => 'Speichern',
        'abbrechen' => 'Abbrechen',
        'anlegen' => 'Anlegen',
        'zusammenlegen_mit' => 'Zusammenlegen mit',
        'zusammenlegen' => 'Zusammenlegen',
        'f_zusammenlegen' => 'Diesen Zettel mit der gewählten Idee zusammenlegen? Er verschwindet von der Wand und steht als Link bei der anderen Idee. Das lässt sich wieder trennen.',
        'zusammenlegen_hinweis' => 'Für ähnliche Ideen: Dieser Zettel verschwindet von der Wand und erscheint als Link bei der anderen Idee. Seine Kommentare bleiben erhalten.',
        'kein_projekt' => 'Für eine Projekt-Karte braucht der Kreis ein aktives Projekt, das du leitest.',
        'projekt_machen' => 'Daraus ein Projekt machen',
        'projekt_knopf' => 'Karte anlegen',
        'projekt_hinweis' => 'Legt die Idee als Karte in der Spalte „Offen“ an, mit einem Link zurück zu diesem Zettel. Der Zettel kommt in die Gruppe „Umsetzen“.',
        'diskussion' => 'Besprechen',
        'zettel_aendern' => 'Zettel ändern',
        'formular_hinweis' => 'Eine Idee pro Zettel. Kurz und klar ist besser als vollständig, den Rest klärt ihr im Gespräch.',
        'f_titel' => 'Deine Idee in einem Satz',
        'f_titel_beispiel' => 'z. B. Gemeinsamer Gemüsegarten am Gemeindehaus',
        'f_text' => 'Ein paar Sätze dazu (freiwillig)',
        'f_text_beispiel' => 'Was ist die Idee, wem hilft sie, was bräuchte es dafür?',
        'f_farbe' => 'Farbe des Zettels',
        'farbe_gelb' => 'Gelb',
        'farbe_gruen' => 'Grün',
        'farbe_blau' => 'Blau',
        'farbe_rosa' => 'Rosa',
        'farbe_lila' => 'Lila',
        'farbe_orange' => 'Orange',
        'f_bild' => 'Bild oder Datei (freiwillig)',
        'f_bild_knopf' => 'Bild oder Datei anhängen',
        'gruppen_hinweis' => 'Gruppen ordnen die Wand. Neue Zettel landen immer in der obersten Gruppe. Wird eine Gruppe gelöscht, wandern ihre Zettel in die oberste verbleibende – es geht nichts verloren. Bei den Standardgruppen bleibt der Name leer, dann erscheint er in der Sprache der lesenden Person.',
        'gruppe_name' => 'Name der Gruppe',
        'gruppe_beispiel' => 'z. B. Für das Sommerfest',
        'eingeklappt' => 'zugeklappt zeigen',
        'n_zettel' => '{n} Zettel',
        'hoch' => 'Nach oben',
        'runter' => 'Nach unten',
        'f_gruppe_loeschen' => 'Diese Gruppe löschen? Ihre Zettel wandern in die oberste verbleibende Gruppe.',
        'neue_gruppe' => 'Neue Gruppe',
        'gespeichert' => 'Gespeichert.',
        'aufgehaengt' => 'Deine Idee hängt an der Wand.',
        'geloescht' => 'Der Zettel ist gelöscht.',
        'verschoben' => 'Der Zettel steht jetzt in „{gruppe}“.',
        'zusammengelegt' => 'Zusammengelegt mit „{titel}“.',
        'getrennt' => 'Der Zettel hängt wieder einzeln an der Wand.',
        'link_idee' => 'Idee auf der Ideenwand',
        'projekt_angelegt' => 'Die Karte ist auf der Projekt-Tafel „{projekt}“ angelegt.',
        'gruppen_max' => 'Mehr als {n} Gruppen gehen nicht.',
        'gruppe_name_fehlt' => 'Bitte gib der Gruppe einen Namen.',
        'gruppe_gespeichert' => 'Die Gruppe ist gespeichert.',
        'gruppe_letzte' => 'Die letzte Gruppe lässt sich nicht löschen.',
        'gruppe_geloescht' => 'Die Gruppe ist gelöscht, ihre Zettel stehen jetzt in „{ziel}“.',
    ];

    public static function t(string $schluessel, array $werte = []): string
    {
        $sprache = self::sprache();
        $text = ($sprache === 'de' ? null : (TexteUebersetzt::TEXTE[$sprache][$schluessel] ?? TexteUebersetzt::TEXTE['en'][$schluessel] ?? null))
            ?? self::DE[$schluessel] ?? $schluessel;
        return $werte === [] ? $text : strtr($text, array_map('strval', $werte));
    }

    /** Fuer die Pruefung der Uebersetzungen (alle Schluessel) */
    public static function schluessel(): array
    {
        return array_keys(self::DE);
    }

    public static function sprache(): string
    {
        return substr((string)Yii::$app->language, 0, 2);
    }
}
