<?php

namespace nexus\modules\gaeste\services;

use Yii;

/**
 * Texte des Gastzugangs, Anrede "du". Deutsch hier, die uebrigen sechs Portalsprachen in TexteUebersetzt.
 * Fehlt ein Text: Englisch, dann Deutsch.
 */
class Texte
{
    public const DE = [
        'modul_beschreibung' => 'Gastzugang für Kreise: persönlicher Link ohne Registrierung, nur für einen Kreis, ohne Stimmrecht.',
        'gaeste' => 'Gäste',
        'keine_rechte' => 'Das darfst du hier nicht.',
        'zaun_gesperrt' => 'Als Gast kannst du nur deinen Kreis besuchen.',

        // Kreis-Seite
        'titel' => 'Gäste in diesem Kreis',
        'erklaerung' => 'Lade Menschen als Gast in diesen Kreis ein – zum Beispiel Mitglieder eines Vereins oder einer Initiative, die erst einmal mitlesen und mitreden möchten. Ein Gast braucht kein Konto: Du bekommst einen persönlichen Link, den du ihm schickst. Damit ist er sofort in diesem Kreis.',
        'kann' => 'Gäste können: die Beiträge dieses Kreises lesen, kommentieren und Fragen stellen, an Online-Treffen teilnehmen und bei Projekt-Kacheln mithelfen.',
        'kann_nicht' => 'Gäste können nicht: abstimmen (Konsent-Runden und Agora), andere als „persönlich getroffen“ bestätigen, etwas verwalten oder andere Kreise sehen.',
        'verantwortung' => 'Wer einlädt, ist für seinen Gast verantwortlich und kann ihn jederzeit wieder ausladen. Ein Link gilt {monate} Monate und lässt sich verlängern.',
        'aus_hinweis' => 'Gäste sind in diesem Kreis ausgeschaltet. Die Kreisleitung kann sie hier einschalten.',
        'schalter_titel' => 'Gäste in diesem Kreis',
        'schalter_an' => 'Gäste erlauben',
        'schalter_aus' => 'Gäste ausschalten',
        'schalter_hinweis' => 'Nur die Kreisleitung sieht diesen Schalter. Sind Gäste erlaubt, darf jeder Mitgestalter dieses Kreises Gäste einladen. Sag den Mitgestaltern Bescheid, dass dann auch Gäste mitlesen.',
        'schalter_aus_hinweis' => 'Ausschalten verhindert neue Einladungen. Bestehende Gäste bleiben, bis sie ausgeladen werden oder ihr Link abläuft.',
        'eingeschaltet' => 'Gäste sind in diesem Kreis jetzt erlaubt.',
        'ausgeschaltet' => 'Gäste sind in diesem Kreis jetzt ausgeschaltet. Bestehende Gäste bleiben, bis sie ausgeladen werden.',

        'einladen_titel' => 'Gast einladen',
        'name' => 'Name des Gastes',
        'name_hinweis' => 'So erscheint er im Kreis, mit dem Zusatz „(Gast)“.',
        'email' => 'E-Mail-Adresse (freiwillig)',
        'email_hinweis' => 'Nur nötig, wenn der Gast Benachrichtigungen per E-Mail bekommen soll. Mit dieser Adresse kann er später auch Mitgestalter werden.',
        'einladen_knopf' => 'Persönlichen Link erzeugen',

        'neu_titel' => 'Der persönliche Link für {name}',
        'neu_erneuert' => 'Der neue Link für {name} – der alte gilt ab sofort nicht mehr.',
        'neu_hinweis' => 'Schick diesen Link nur an {name}, zum Beispiel per E-Mail oder Messenger. Wer den Link hat, ist {name} – er ist wie ein Haustürschlüssel. Du siehst ihn nur jetzt; geht er verloren, erzeugst du einfach einen neuen.',
        'kopieren' => 'Link kopieren',
        'kopiert' => 'Kopiert!',
        'teilen' => 'Teilen …',

        'liste_titel' => 'Gäste',
        'liste_leer' => 'Noch keine Gäste in diesem Kreis.',
        'liste_nur_eigene' => 'Du siehst die Gäste, die du eingeladen hast. Die Kreisleitung sieht alle.',
        'eingeladen_von' => 'eingeladen von {name}',
        'gueltig_bis' => 'gültig bis {datum}',
        'zuletzt' => 'zuletzt da: {datum}',
        'nie_da' => 'Link noch nicht geöffnet',
        'st_aktiv' => 'aktiv',
        'st_abgelaufen' => 'abgelaufen',
        'st_ausgeladen' => 'ausgeladen',
        'neuer_link' => 'Neuer Link',
        'neuer_link_frage' => 'Einen neuen Link erzeugen? Der bisherige Link gilt dann nicht mehr, und der Gast wird abgemeldet.',
        'verlaengern' => 'Verlängern',
        'wieder_einladen' => 'Wieder einladen',
        'ausladen' => 'Ausladen',
        'ausladen_frage' => '{name} ausladen? Der Gast kommt dann nicht mehr in den Kreis. Seine Beiträge bleiben stehen.',
        'verlaengert' => '{name} ist jetzt bis {datum} Gast.',
        'ausgeladen_meldung' => '{name} ist ausgeladen.',

        'fehler_name' => 'Bitte gib einen Namen mit 2 bis 60 Zeichen ein.',
        'fehler_email' => 'Diese E-Mail-Adresse sieht nicht richtig aus.',
        'fehler_email_vergeben' => 'Mit dieser E-Mail-Adresse gibt es schon ein Konto im Portal. Ist es ein Mitgestalter, kannst du ihn ganz normal in den Kreis einladen.',
        'fehler_zu_viele' => 'In diesem Kreis sind schon {n} Gäste. Mehr sind nicht möglich – lade erst jemanden aus, dessen Besuch vorbei ist.',

        // Zugang (Seiten fuer den Gast)
        'link_ungueltig_titel' => 'Dieser Link funktioniert nicht',
        'link_ungueltig' => 'Dieser Gast-Link ist nicht (mehr) gültig. Vielleicht wurde inzwischen ein neuer erzeugt. Bitte frag die Person, die dich eingeladen hat, nach einem neuen Link.',
        'beendet_titel' => 'Dein Gastzugang ist beendet',
        'beendet' => 'Dein Gastzugang ist beendet. Bitte frag die Person, die dich eingeladen hat, falls du wieder dabei sein möchtest.',
        'abgelaufen' => 'Dein Gastzugang ist abgelaufen.',
        'ausgeladen' => 'Dein Gastzugang wurde beendet.',
        'beendet_wer' => 'Wenn du wieder dabei sein möchtest, wende dich an {name}.',
        'schon_mitgestalter' => 'Du bist inzwischen Mitgestalter. Melde dich bitte ganz normal an.',
        'andere_titel' => 'Im Browser ist schon jemand angemeldet',
        'andere' => 'In diesem Browser ist gerade {name} angemeldet. Dieser Link ist der Gastzugang für {gast}.',
        'andere_hinweis' => 'Möchtest du den Link nur ausprobieren? Öffne ihn besser in einem privaten Fenster oder auf einem anderen Gerät.',
        'andere_weiter' => 'Abmelden und als {gast} weiter',
        'andere_zurueck' => 'Abbrechen, angemeldet bleiben',

        'charta_titel' => 'Willkommen bei N.E.X.U.S.!',
        'charta_text' => 'Schön, dass du da bist, {name}. Du bist als Gast im Kreis „{kreis}“. Bevor es losgeht, bitten wir dich, unsere Charta kurz zu lesen – sie beschreibt, wie wir miteinander umgehen: respektvoll, ehrlich und im Dienst des Lebens.',
        'charta_lesen' => 'Charta lesen (Kurzfassung)',
        'charta_haken' => 'Ich habe die Charta gelesen und möchte mich als Gast daran halten.',
        'charta_knopf' => 'In den Kreis',
        'charta_fehlt' => 'Bitte setze zuerst das Häkchen.',
        'charta_als_gast' => 'Als Gast kannst du lesen, kommentieren, Fragen stellen, an Online-Treffen teilnehmen und bei Projekt-Kacheln mithelfen. Abstimmen und Verwalten bleibt den Mitgestaltern vorbehalten. Du bleibst auf diesem Gerät angemeldet; dein persönlicher Link bringt dich jederzeit wieder hinein.',

        'menue_mitgestalter_werden' => 'Mitgestalter werden',
        'aufstieg_titel' => 'Mitgestalter werden',
        'aufstieg_text' => 'Es gefällt dir hier? Als Mitgestalter kannst du in allen Kreisen mitmachen, mitentscheiden und eigene Ideen einbringen. Deine bisherigen Beiträge und Kommentare nimmst du mit – es bleibt dein Konto.',
        'aufstieg_schritt1' => 'Schritt 1: Deine E-Mail-Adresse',
        'aufstieg_email_hinweis' => 'Mit genau dieser Adresse legst du gleich dein Konto an. Daran erkennt das Portal, dass du es bist.',
        'aufstieg_email_knopf' => 'Speichern',
        'aufstieg_schritt2' => 'Schritt 2: Konto anlegen',
        'aufstieg_schritt2_text' => 'Leg jetzt dein Konto an. Wichtig: Nimm genau diese E-Mail-Adresse:',
        'aufstieg_knopf' => 'Konto anlegen',
        'aufstieg_danach' => 'Nach der Bestätigung deiner E-Mail meldest du dich an – und bist als Mitgestalter wieder in deinem Kreis, mit allem, was du bisher geschrieben hast.',
        'aufstieg_kein_link' => 'Die Registrierung ist gerade nicht erreichbar. Bitte frag die Person, die dich eingeladen hat.',
    ];

    /** @param array<string, string|int> $ersetzen */
    public static function t(string $schluessel, array $ersetzen = []): string
    {
        $sprache = self::sprache();
        $text = ($sprache === 'de' ? null : (TexteUebersetzt::TEXTE[$sprache][$schluessel] ?? TexteUebersetzt::TEXTE['en'][$schluessel] ?? null))
            ?? self::DE[$schluessel] ?? $schluessel;
        return $ersetzen === [] ? $text : strtr($text, array_map('strval', $ersetzen));
    }

    public static function sprache(): string
    {
        return substr((string)Yii::$app->language, 0, 2);
    }
}
