<?php

namespace nexus\modules\team\services;

use humhub\modules\content\models\Content;
use humhub\modules\mail\models\forms\CreateMessage;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use RuntimeException;
use Yii;

/**
 * Nova formuliert einen Begruessungsvorschlag fuer einen neuen Mitgestalter -- das Teammitglied liest ihn, ergaenzt
 * Persoenliches und schickt ihn unter seinem eigenen Namen ab. Ob Nova ueberhaupt gefragt wird, entscheidet das
 * Teammitglied; die anderen Wege (Vorlage kopieren, selbst schreiben) bleiben.
 *
 * Feste Regel (Lehre aus einer Verwechslung, Dezember 2026): Persoenliches NUR aus dem, was der Mensch selbst
 * geschrieben hat -- Antworten seiner Beitrittsanfrage und seine eigene Vorstellung. Nichts aus anderen Quellen.
 */
class NovaVorschlag
{
    private const MAX_VORSTELLUNG = 3000;

    public static function moeglich(): bool
    {
        return class_exists(\nexus\modules\communityAssistant\services\AiService::class)
            && Yii::$app->getModule('nexus-community-assistant') !== null;
    }

    /** @throws RuntimeException */
    public static function vorschlag(User $mensch, User $ich): string
    {
        $angaben = self::angaben($mensch);
        $sprache = self::sprache($mensch);
        $ichName = trim((string)($ich->profile->firstname ?? '')) ?: (string)$ich->username;
        $vorname = trim((string)($mensch->profile->firstname ?? '')) ?: (string)$mensch->username;

        $system = <<<TXT
Du schreibst im Auftrag von {$ichName} aus dem Community-Team von N.E.X.U.S. eine kurze, warmherzige persönliche
Begrüßungsnachricht an einen neuen Mitgestalter im Portal. Der Mensch soll spüren, dass er wirklich willkommen ist und
dass sich hier jemand über ihn freut. {$ichName} liest den Entwurf, ergänzt ihn und schickt
ihn unter eigenem Namen ab. Schreibe in der Ich-Form als {$ichName}, nicht als KI und nicht als Nova.

Regeln:
- Sprache: die Sprache mit dem Kürzel "{$sprache}". Duzen (bzw. die übliche vertraute Anrede dieser Sprache).
- KEINE Anrede, KEIN Willkommensgruß und KEINE Vorstellung von dir am Anfang -- Anrede („Hallo {$vorname},“) und der
  erste Satz („Herzlich willkommen bei N.E.X.U.S.! Ich bin {$ichName} aus dem Community-Team.“) werden fest davor gesetzt.
  Beginne direkt mit dem, was der Mensch geschrieben hat.
- Die Mitglieder von N.E.X.U.S. heißen „Mitgestalter“ – in anderen Sprachen: co-creators (en), cocreadores (es),
  соавторы (ru), co-créateurs (fr), medevormers (nl), συνδημιουργοί (el). Nie „Mitglieder“ oder andere Wörter dafür.
  Die angeschriebene Person selbst aber nicht so bezeichnen (kein „willkommen als Mitgestalter“) -- das Wort nur für
  die anderen verwenden, so passt es für jeden Menschen.
- Greife ein bis zwei Dinge auf, die der Mensch SELBST in den Angaben unten geschrieben hat, und zeige, dass du dich
  darüber freust und es wertschätzt. Erfinde NICHTS dazu: keine Orte, Berufe, Familienverhältnisse oder Absichten, die nicht
  wörtlich in den Angaben stehen. Fehlen Angaben, bleib allgemein und freundlich.
- Keine Gesundheits-, Religions- oder Politikthemen ansprechen, auch wenn sie in den Angaben vorkommen.
- Ziel der Nachricht ist, den Menschen zum Mitmachen einzuladen, in dieser Reihenfolge:
  1. Hat er sich noch nicht vorgestellt: freundlich einladen, sich im Kreis „Vorstellungen“ kurz vorzustellen.
  2. Empfiehl genau EINEN Arbeitskreis aus der Liste „Arbeitskreise“, der am besten zu dem passt, was er selbst über
     seine Fähigkeiten, Wünsche oder Ideen geschrieben hat. Sag in einem kurzen Satz, warum er passt, und lade ein,
     dort reinzuschauen und mitzumachen (Beitritt über den Kreis anfragen). Nenne den Kreis genau so wie in der Liste.
     Geben die Angaben keinen Hinweis, nenne keinen bestimmten Kreis, sondern lade ein, sich in der Kreis-Übersicht
     die Arbeitskreise anzusehen -- es gibt sie zu vielen Themen.
  3. Einen Orts-Kreis nur nennen, wenn der Mensch diesen Ort selbst erwähnt hat.
  Keine Links, keine erfundenen Kreise.
- KEINE Fragen an den Menschen stellen -- keine Rückfragen, kein „Was denkst du?“, kein „Erzähl mal“, keine Bitte um
  Rückmeldung oder Feedback. Die Nachricht soll nichts verlangen, das beantwortet werden muss (sonst wird das Team mit
  Antworten überlastet). Also auch kein Fragezeichen im Text.
- Höchstens 140 Wörter. Kein Betreff, keine Platzhalter. Schreib KEINEN Gruß am Ende und NICHT deinen Namen, und keinen
  Satz wie „Bei Fragen melde dich“ -- Hilfe-Satz, Gruß und Name werden danach fest angefügt. Hör mit dem letzten
  inhaltlichen Satz auf.

So soll es klingen -- wie eine kurze Nachricht, die ein Mensch zwischendurch selbst tippt:
- Reiner Fließtext in zwei bis drei kurzen Absätzen. KEINE Formatierung: keine Aufzählungen, kein Fett oder Kursiv,
  keine Überschriften, keine Sternchen, keine Doppelpunkt-Listen. Höchstens ein Emoji, gern gar keins.
- Alltagssprache, einfache Wörter, unterschiedlich lange Sätze. Herzlich und zugewandt, mit echter Freude -- so, wie
  man einen neuen Menschen in einer Gemeinschaft begrüßt, die man liebt. Nicht förmlich, nicht zurückhaltend, aber
  auch nicht übertrieben.
- Vermeide typische Floskeln von Werbe- und KI-Texten, z. B. „spricht mir aus dem Herzen“, „inspirierend“, „Reise“,
  „spannend“, „Schön, dass du den Weg zu uns gefunden hast“. Keine Gedankenstriche als Stilmittel, höchstens ein
  Ausrufezeichen.
- Gib nichts wörtlich in Anführungszeichen wieder, sondern greif es mit eigenen Worten auf, so wie man es aus dem Kopf
  zusammenfasst.
TXT;
        $prompt = "Angaben des Menschen (nur diese verwenden):\n" . $angaben
            . "\n\nKreise im Portal:\n" . implode("\n", self::kreise());

        $ki = new \nexus\modules\communityAssistant\services\AiService();
        $text = self::alsFliesstext($ki->frage($prompt, $system, 0.8));
        $text = self::mitAnfang(self::mitSchluss($text, $sprache, $ichName), $sprache, $vorname, $ichName);
        if ($text === '') {
            throw new RuntimeException('Leere Antwort');
        }
        return $text;
    }

    /** Fester Satz vor dem Gruss (Josh, 16.12.2026): Hilfe anbieten und auf Nova hinweisen */
    private const SCHLUSSSATZ = [
        'de' => 'Wenn du Fragen hast, kannst du dich gerne an mich wenden. Für schnelle Fragen zum Portal ist auch Nova da, unsere KI-Assistentin – du findest sie oben unter „Hilfe“.',
        'en' => 'If you have any questions, feel free to get in touch with me. For quick questions about the portal there is also Nova, our AI assistant – you will find her at the top under “Help”.',
        'es' => 'Si tienes preguntas, puedes escribirme cuando quieras. Para dudas rápidas sobre el portal también está Nova, nuestra asistente de IA: la encuentras arriba en «Ayuda».',
        'ru' => 'Если у тебя есть вопросы, смело обращайся ко мне. С быстрыми вопросами о портале поможет и Nova, наш ИИ-ассистент: её можно найти вверху в разделе «Помощь».',
        'fr' => 'Si tu as des questions, n’hésite pas à t’adresser à moi. Pour les questions rapides sur le portail, il y a aussi Nova, notre assistante IA – tu la trouves en haut sous « Aide ».',
        'nl' => 'Als je vragen hebt, kun je je gerust tot mij wenden. Voor snelle vragen over het portaal is er ook Nova, onze AI-assistent – je vindt haar bovenaan onder „Hulp”.',
        'el' => 'Αν έχεις ερωτήσεις, μπορείς να απευθυνθείς σε μένα. Για γρήγορες ερωτήσεις σχετικά με την πύλη υπάρχει και η Nova, η βοηθός τεχνητής νοημοσύνης μας – θα τη βρεις επάνω στη «Βοήθεια».',
    ];

    /** Fester Anfang (Josh, 16.12.2026): Anrede, dann „Herzlich willkommen … Ich bin <Name> aus dem Community-Team.“ */
    private const ANREDE = [
        'de' => 'Hallo {v},', 'en' => 'Hi {v},', 'es' => 'Hola, {v}:', 'ru' => 'Привет, {v}!', 'fr' => 'Bonjour {v},',
        'nl' => 'Hoi {v},', 'el' => 'Γεια σου {v},',
    ];
    private const ERSTER_SATZ = [
        'de' => 'Herzlich willkommen bei N.E.X.U.S.! Ich bin {ich} aus dem Community-Team.',
        'en' => 'A warm welcome to N.E.X.U.S.! I’m {ich} from the community team.',
        'es' => '¡Te damos una cálida bienvenida a N.E.X.U.S.! Soy {ich}, del equipo de la comunidad.',
        'ru' => 'Сердечно приветствую тебя в N.E.X.U.S.! Я {ich} из команды сообщества.',
        'fr' => 'Bienvenue chez N.E.X.U.S. ! Je suis {ich}, de l’équipe de la communauté.',
        'nl' => 'Van harte welkom bij N.E.X.U.S.! Ik ben {ich} van het communityteam.',
        'el' => 'Καλώς ήρθες στο N.E.X.U.S.! Είμαι {ich}, από την ομάδα της κοινότητας.',
    ];

    /** Anrede und festen ersten Satz davorsetzen; eine trotzdem geschriebene Anrede der KI entfernen */
    public static function mitAnfang(string $text, string $sprache, string $vorname, string $ich): string
    {
        $zeilen = explode("\n", ltrim($text));
        $erste = trim((string)($zeilen[0] ?? ''));
        if ($erste !== '' && mb_strlen($erste) <= 40 && (mb_stripos($erste, $vorname) !== false || preg_match('/^(hallo|hi|hey|hello|dear|liebe|lieber|hola|hoi|bonjour|salut|привет|здравствуй|γεια)\b/iu', $erste))) {
            array_shift($zeilen);
        }
        $rest = ltrim(implode("\n", $zeilen));
        $anrede = strtr(self::ANREDE[$sprache] ?? self::ANREDE['en'], ['{v}' => $vorname]);
        $satz = strtr(self::ERSTER_SATZ[$sprache] ?? self::ERSTER_SATZ['en'], ['{ich}' => $ich]);
        return $anrede . "\n\n" . $satz . ' ' . $rest;
    }

    /** Gruss vor dem Namen, warm (Josh, 16.12.2026) */
    private const GRUSS = [
        'de' => 'Herzliche Grüße', 'en' => 'Warm regards', 'es' => 'Un abrazo', 'ru' => 'С теплом,',
        'fr' => 'Chaleureusement,', 'nl' => 'Hartelijke groet,', 'el' => 'Με θερμούς χαιρετισμούς,',
    ];

    /**
     * Schluss fest anfuegen: erst der Hilfe-Satz, dann Gruss und Name (Josh: „if you have any questions“ gehoert nach
     * oben, „Best regards, Isabel“ ans Ende). Schreibt die KI trotz Anweisung einen eigenen Gruss, wird er entfernt.
     */
    public static function mitSchluss(string $text, string $sprache, string $name): string
    {
        $absaetze = preg_split('/\n\s*\n/u', trim($text)) ?: [trim($text)];
        for ($i = 0; $i < 2 && count($absaetze) > 1; $i++) {
            $letzter = trim((string)end($absaetze));
            $kurz = mb_strlen($letzter) <= 50;
            $istGruss = $kurz && (mb_stripos($letzter, $name) !== false
                || preg_match('/(gr(ü|ue)(ß|ss)e|regards|^best\b|^cheers|abrazo|saludos|с тепл|всего доброго|chaleureusement|cordialement|amitiés|^bises|groet|χαιρετ|^με αγάπη)/iu', $letzter)
                || preg_match('/,\s*$/u', $letzter));
            if (!$istGruss) {
                break;
            }
            array_pop($absaetze);
        }
        // Auch ein Gruss in der letzten Zeile eines Absatzes („… Viel Freude!\nBest,\nIsabel“)
        $letzter = (string)array_pop($absaetze);
        $zeilen = explode("\n", $letzter);
        while (count($zeilen) > 1 && mb_strlen(trim((string)end($zeilen))) <= 40
            && (mb_stripos((string)end($zeilen), $name) !== false || preg_match('/,\s*$/u', (string)end($zeilen)))) {
            array_pop($zeilen);
        }
        $absaetze[] = trim(implode("\n", $zeilen));
        $absaetze[] = self::SCHLUSSSATZ[$sprache] ?? self::SCHLUSSSATZ['en'];
        $absaetze[] = (self::GRUSS[$sprache] ?? self::GRUSS['en']) . "\n" . $name;
        return implode("\n\n", array_filter($absaetze, fn($a) => trim($a) !== ''));
    }

    /** Formatierung entfernen, falls die KI sich nicht an die Anweisung haelt (Fett, Ueberschriften, Aufzaehlungen) */
    public static function alsFliesstext(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/^\s{0,3}#{1,6}\s*/mu', '', $text);            // Ueberschriften
        $text = preg_replace('/(\*\*|__)(.+?)\1/u', '$2', $text);            // fett
        $text = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '$1', $text); // kursiv
        $text = preg_replace('/^\s*(?:[-*•]|\d+[.)])\s+/mu', '', $text);    // Aufzaehlungszeichen
        $text = preg_replace('/\n{3,}/u', "\n\n", $text);
        return trim((string)$text);
    }

    /** Was der Mensch selbst geschrieben hat: Beitrittsanfrage und eigene Vorstellung */
    private static function angaben(User $mensch): string
    {
        $teile = [];
        $roh = Yii::$app->db->createCommand('SELECT antworten FROM nexus_mitgliedsanfrage WHERE user_id = :u', [':u' => $mensch->id])->queryScalar();
        $fragen = [
            'aufmerksam' => 'Wie auf N.E.X.U.S. aufmerksam geworden',
            'erwartung' => 'Was erhofft er/sie sich',
            'faehigkeiten' => 'Fähigkeiten oder Beruf',
            'einbringen' => 'Was möchte er/sie einbringen',
        ];
        $antworten = $roh ? json_decode((string)$roh, true) : null;
        if (is_array($antworten)) {
            foreach ($fragen as $schluessel => $frage) {
                $wert = trim((string)($antworten[$schluessel] ?? ''));
                if ($wert !== '') {
                    $teile[] = '- ' . $frage . ': ' . $wert;
                }
            }
        }
        $vorstellung = self::vorstellung($mensch);
        $teile[] = $vorstellung !== '' ? "- Eigene Vorstellung im Kreis „Vorstellungen“: " . $vorstellung : '- Hat sich noch nicht vorgestellt.';
        return $teile === [] ? '(keine Angaben)' : implode("\n", $teile);
    }

    private static function vorstellung(User $mensch): string
    {
        $modul = Yii::$app->getModule('nexus-community-assistant');
        $kreisId = $modul !== null && isset($modul->vorstellungenKreis) ? (int)$modul->vorstellungenKreis : 0;
        $kreis = $kreisId > 0 ? Space::findOne($kreisId) : null;
        if ($kreis === null) {
            return '';
        }
        $text = Yii::$app->db->createCommand(
            "SELECT p.message FROM post p
               JOIN content c ON c.object_model = :m AND c.object_id = p.id
              WHERE c.contentcontainer_id = :cc AND c.created_by = :u AND c.state = :st
              ORDER BY c.created_at ASC LIMIT 1",
            [':m' => \humhub\modules\post\models\Post::class, ':cc' => $kreis->contentcontainer_id, ':u' => $mensch->id, ':st' => Content::STATE_PUBLISHED]
        )->queryScalar();
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
        return mb_substr($text, 0, self::MAX_VORSTELLUNG);
    }

    /**
     * Kreise zum Empfehlen, nach Gruppen der Kreis-Uebersicht (sort_order): Arbeitskreise 30-199 (ohne Kreis 0 =
     * Entwicklungsrat und Kreis 1, in dem ohnehin alle sind), Orts-Kreise 200-299, Themenkreise 300-899.
     */
    private static function kreise(): array
    {
        $zeilen = Yii::$app->db->createCommand(
            'SELECT name, description, sort_order FROM space WHERE status = 1 AND visibility >= 1 AND sort_order BETWEEN 30 AND 899 ORDER BY sort_order, name'
        )->queryAll();
        $gruppen = ['Arbeitskreise' => [], 'Orts-Kreise' => [], 'Themenkreise' => []];
        foreach ($zeilen as $z) {
            $o = (int)$z['sort_order'];
            $gruppe = $o < 200 ? 'Arbeitskreise' : ($o < 300 ? 'Orts-Kreise' : 'Themenkreise');
            $info = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$z['description'])));
            $gruppen[$gruppe][] = '- ' . $z['name'] . ($info !== '' && $gruppe !== 'Orts-Kreise' ? ': ' . mb_substr($info, 0, 160) : '');
        }
        $ausgabe = [];
        foreach ($gruppen as $titel => $liste) {
            if ($liste !== []) {
                $ausgabe[] = $titel . ':';
                array_push($ausgabe, ...$liste);
            }
        }
        return $ausgabe;
    }

    private const BETREFF = [
        'de' => 'Willkommen bei N.E.X.U.S. 🌱', 'en' => 'Welcome to N.E.X.U.S. 🌱', 'es' => 'Bienvenida a N.E.X.U.S. 🌱',
        'ru' => 'Добро пожаловать в N.E.X.U.S. 🌱', 'fr' => 'Bienvenue chez N.E.X.U.S. 🌱', 'nl' => 'Welkom bij N.E.X.U.S. 🌱',
        'el' => 'Καλωσόρισμα στο N.E.X.U.S. 🌱',
    ];

    /**
     * Begruessungen nur auf Deutsch oder Englisch (Josh, 16.12.2026): Deutsch, wenn der Mensch Deutsch eingestellt hat
     * (ohne Einstellung ebenfalls Deutsch), sonst Englisch.
     */
    public static function sprache(\humhub\modules\user\models\User $mensch): string
    {
        $code = strtolower(explode('-', (string)$mensch->language)[0]);
        return $code === '' || $code === 'de' ? 'de' : 'en';
    }

    private static function betreff(string $sprache): string
    {
        $code = strtolower(explode('-', $sprache)[0]);
        return self::BETREFF[$code] ?? self::BETREFF['en'];
    }

    /** Nachricht unter dem Namen des Teammitglieds senden. @throws RuntimeException */
    public static function senden(User $mensch, string $text): void
    {
        $text = trim($text);
        if (mb_strlen($text) < 10) {
            throw new RuntimeException(Texte::t('nova_zu_kurz'));
        }
        $formular = new CreateMessage([
            'recipient' => [$mensch->guid],
            'message' => $text,
            'title' => self::betreff(self::sprache($mensch)),
        ]);
        if (!$formular->save()) {
            $fehler = $formular->getFirstErrors();
            throw new RuntimeException($fehler !== [] ? (string)reset($fehler) : Texte::t('nova_fehler'));
        }
    }
}
