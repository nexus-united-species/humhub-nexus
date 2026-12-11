<?php

namespace humhub\modules\nexusTranslate;

/**
 * Zentrales N.E.X.U.S.-Glossar (Josh, 26.09.2026). Wird JEDER Uebersetzung mitgegeben
 * (Module::uebersetzen) -- Beitraege, Kommentare, Wiki, Termine, Kreisnamen, "Translate"-Knopf.
 * Vorher galt es nur fuer Kreisnamen; in Beitraegen stand dann z. B. "en Kreis 2" statt "en Círculo 2".
 *
 * Pflege: Zeile ergaenzen/aendern und VERSION hochzaehlen. Die Versionsnummer steckt in der
 * Pruefsumme jeder gespeicherten Uebersetzung (UebersetzungsSpeicher::pruefsumme) -- aendert sie
 * sich, gelten alle automatischen Uebersetzungen als veraltet und entstehen beim naechsten Lesen
 * neu (oder sofort mit werkzeuge_vorab_uebersetzen.php). Eine neue Sprache (z. B. Russisch) =
 * je Zeile eine Spalte mehr und ein Eintrag in NAMEN.
 * Die Begriffe folgen den schon gepflegten Kreisnamen ("Círculo 3 -- Plano - AETHER & Economía").
 */
class Glossar
{
    public const VERSION = 1;

    public const NAMEN = ['de' => 'German', 'en' => 'English', 'es' => 'Spanish', 'ru' => 'Russian', 'fr' => 'French', 'nl' => 'Dutch', 'el' => 'Greek'];

    /** Feste Entsprechungen, je Zeile derselbe Begriff in allen Sprachen. */
    public const BEGRIFFE = [
        ['de' => 'Kreis', 'en' => 'Circle', 'es' => 'Círculo', 'ru' => 'Круг', 'fr' => 'Cercle', 'nl' => 'Kring', 'el' => 'Κύκλος'],
        ['de' => 'Kreise', 'en' => 'Circles', 'es' => 'Círculos', 'ru' => 'Круги', 'fr' => 'Cercles', 'nl' => 'Kringen', 'el' => 'Κύκλοι'],
        ['de' => 'Bauplan', 'en' => 'Blueprint', 'es' => 'Plano', 'ru' => 'Генеральный план', 'fr' => 'Plan directeur', 'nl' => 'Blauwdruk', 'el' => 'Σχεδιάγραμμα'],
        ['de' => 'Menschheitsfamilie', 'en' => 'Human Family', 'es' => 'Familia Humana', 'ru' => 'Человеческая семья', 'fr' => 'Famille humaine', 'nl' => 'Menselijke familie', 'el' => 'Ανθρώπινη οικογένεια'],
        ['de' => 'Gemeinschaft', 'en' => 'community', 'es' => 'comunidad', 'ru' => 'сообщество', 'fr' => 'communauté', 'nl' => 'gemeenschap', 'el' => 'κοινότητα'],
        ['de' => 'Gemeinschaften', 'en' => 'communities', 'es' => 'comunidades', 'ru' => 'сообщества', 'fr' => 'communautés', 'nl' => 'gemeenschappen', 'el' => 'κοινότητες'],
        ['de' => 'Unterstützer', 'en' => 'Supporters', 'es' => 'Colaboradores', 'ru' => 'Сторонники', 'fr' => 'Contributeurs', 'nl' => 'Supporters', 'el' => 'Υποστηρικτές'],
        // Seit 10.12.2026 heissen Mitglieder im Portal "Mitgestalter" (Josh). Ohne diese Zeile wurde es im Spanischen zu
        // "colaboradores" -- das ist oben schon "Unterstuetzer". VERSION bewusst nicht erhoeht (sonst entstuenden alle
        // gespeicherten Uebersetzungen neu); gilt fuer neue und geaenderte Texte.
        ['de' => 'Mitgestalter', 'en' => 'co-creators', 'es' => 'cocreadores', 'ru' => 'соавторы', 'fr' => 'co-créateurs', 'nl' => 'medevormers', 'el' => 'συνδημιουργοί'],
        ['de' => 'Entwicklungsrat', 'en' => 'Development Council', 'es' => 'Consejo de Desarrollo', 'ru' => 'Совет по развитию', 'fr' => 'Conseil de développement', 'nl' => 'Ontwikkelingsraad', 'el' => 'Συμβούλιο Ανάπτυξης'],
        ['de' => 'Hauptgruppe', 'en' => 'Main Group', 'es' => 'Grupo principal', 'ru' => 'Основная группа', 'fr' => 'Groupe principal', 'nl' => 'Hoofdgroep', 'el' => 'Κύρια ομάδα'],
        ['de' => 'Ortsgruppe', 'en' => 'local group', 'es' => 'grupo local', 'ru' => 'местная группа', 'fr' => 'groupe local', 'nl' => 'lokale groep', 'el' => 'τοπική ομάδα'],
    ];

    /** Eigennamen, die in keiner Sprache uebersetzt werden. */
    public const UNVERAENDERT = ['N.E.X.U.S.', 'NEXUS', 'OneApp', 'AETHER', 'VITA', 'TERRA', 'AURA', 'DAO', 'Mesh', 'Jitsi', 'HumHub'];

    /** Anweisung fuer das Uebersetzungsmodell, passend zur Zielsprache. */
    public static function anweisung(string $ziel): string
    {
        if (!isset(self::NAMEN[$ziel])) {
            return '';
        }
        $zeilen = [];
        foreach (self::BEGRIFFE as $zeile) {
            if (!isset($zeile[$ziel])) {
                continue;
            }
            $andere = array_unique(array_values(array_diff_key($zeile, [$ziel => true])));
            $zeilen[] = '"' . implode('" / "', $andere) . '" -> "' . $zeile[$ziel] . '"';
        }
        return 'Use this fixed N.E.X.U.S. glossary (always use the ' . self::NAMEN[$ziel] . ' term on the right, '
            . 'also inside names and titles): ' . implode('; ', $zeilen) . '. '
            // Sonst uebernimmt das Modell die Grossschreibung der Liste: "nuestra Comunidad" mitten im Satz.
            . 'Adapt capitalization, articles and plural to the sentence as normal grammar requires. '
            . 'Never translate these names: ' . implode(', ', self::UNVERAENDERT) . '.';
    }
}
