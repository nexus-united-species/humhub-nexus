<?php

namespace nexus\modules\projekte\services;

use nexus\modules\projekte\models\Antwort;
use nexus\modules\projekte\models\Karte;
use nexus\modules\projekte\models\Stimme;
use Yii;

/**
 * Inhalte von Projekten und lesbare Dateien in die Sprache der lesenden Person uebersetzen, nur auf Knopfdruck.
 * Nutzt Zugang und Speicher von nexus-translate: jeder Text je Sprache nur einmal, nach einer Aenderung neu.
 * Ohne dieses Modul erscheint kein Knopf. Textaenderungen eines Vorschlags (vorher/nachher) bleiben bewusst
 * im Original: dort kommt es auf den genauen Wortlaut an.
 */
class Uebersetzen
{
    private const ERKENNUNG = 'humhub\modules\nexusTranslate\SprachErkennung';
    private const SPEICHER = 'humhub\modules\nexusTranslate\UebersetzungsSpeicher';

    /** Gemessen: 40.000 Zeichen brauchten 75 s, 76.000 Zeichen scheiterten auch nach 350 s und drei Versuchen. */
    public const MAX_ZEICHEN_DATEI = 50000;

    private const KURZ = 'This is a short label from a project board: output only the translation.';

    public static function moeglich(): bool
    {
        return class_exists(self::SPEICHER) && Yii::$app->hasModule('nexus-translate') && self::ziel() !== null;
    }

    public static function ziel(): ?string
    {
        return class_exists(self::ERKENNUNG) ? (self::ERKENNUNG)::leser() : null;
    }

    /** Attribut fuer ein Element, dessen Text der Knopf austauscht. */
    public static function attr(string $art, int $id): string
    {
        return ' data-nx-pj-tr="' . $art . ':' . $id . '"';
    }

    /**
     * Lohnt sich der Knopf? Ja, wenn ein Text sicher in einer anderen Sprache geschrieben ist. Kurze Texte erkennt die
     * Sprachprobe nicht; sind alle so kurz, gilt die Annahme, dass sie deutsch sind (wie die meisten Inhalte im Portal).
     *
     * @param array<int, string|null> $texte
     */
    public static function noetig(array $texte): bool
    {
        if (!self::moeglich()) {
            return false;
        }
        $ziel = self::ziel();
        $vorhanden = $eigene = false;
        foreach ($texte as $text) {
            if (trim((string)$text) === '') {
                continue;
            }
            $vorhanden = true;
            $von = (self::ERKENNUNG)::erkenne($text);
            if ($von !== null && $von !== $ziel) {
                return true;
            }
            $eigene = $eigene || $von === $ziel;
        }
        return $vorhanden && !$eigene && $ziel !== 'de';
    }

    /** @return array<int, string|null> alle uebersetzbaren Texte einer Kachel */
    public static function texteDerKarte(Karte $karte): array
    {
        $stimmen = Stimme::find()->select(['id', 'text'])->where(['karte_id' => $karte->id])->andWhere(['not', ['text' => null]])->asArray()->all();
        return array_merge(
            [$karte->titel, $karte->beschreibung, $karte->zusammenfassung, $karte->begruendung],
            array_map(fn($s) => $s->text, $karte->schritte),
            array_column($stimmen, 'text'),
            Antwort::find()->select('text')->where(['stimme_id' => array_column($stimmen, 'id')])->column()
        );
    }

    /** Liefert den Text in der Sprache der lesenden Person; ist er schon in dieser Sprache, ohne KI-Aufruf unveraendert. */
    public static function text(string $typ, int $id, string $text, bool $kurz = false): string
    {
        $ziel = self::ziel();
        if ($ziel === null || trim($text) === '' || (self::ERKENNUNG)::erkenne($text) === $ziel) {
            return $text;
        }
        return (self::SPEICHER)::markdown($typ, $id, $text, $ziel, $kurz ? self::KURZ : '');
    }

    // ── Teams und Aufgaben (Mitgestalten, Teamseiten, Startseite) ─────────────────────────────────────────────

    /** Alle Portal-Sprachen. Die Texte der Teams entstehen fast immer deutsch, werden aber in allen Sprachen gelesen. */
    public const SPRACHEN = ['de', 'en', 'es', 'ru', 'fr', 'nl', 'el'];

    /** Feld => Kennung im Uebersetzungs-Speicher (hoechstens 7 Zeichen) */
    private const TEAM_FELDER = ['titel' => 'tm_ti', 'auftrag' => 'tm_au', 'arbeitsweise' => 'tm_ar'];
    private const AUFGABE_FELDER = ['titel' => 'tma_ti', 'beschreibung' => 'tma_be', 'faehigkeit' => 'tma_fa', 'aufwand' => 'tma_aw'];

    private const TEAM_ZUSATZ = 'This is a short text from the volunteer task board of a community (team name, task, skill or time '
        . 'needed such as "1 hour per week"): output only the translation, keep it short.';

    private const CACHE = 'humhub\modules\nexusTranslate\models\TranslationCache';

    /**
     * Text eines Teams in der Sprache der lesenden Person -- nur aus dem Speicher, nie mit KI-Aufruf beim Anzeigen
     * (die Startseite muss schnell bleiben). Fehlt die Uebersetzung noch (gerade gespeichert), steht das Original da.
     */
    public static function team(\nexus\modules\projekte\models\Team $team, string $feld): string
    {
        return self::ausSpeicher(self::TEAM_FELDER[$feld], (int)$team->id, (string)$team->$feld);
    }

    public static function aufgabe(\nexus\modules\projekte\models\TeamAufgabe $aufgabe, string $feld): string
    {
        return self::ausSpeicher(self::AUFGABE_FELDER[$feld], (int)$aufgabe->id, (string)$aufgabe->$feld);
    }

    private static function ausSpeicher(string $typ, int $id, string $text): string
    {
        $ziel = self::ziel();
        if ($ziel === null || trim($text) === '' || !class_exists(self::CACHE) || self::spracheVon($text) === $ziel) {
            return $text;
        }
        $eintrag = (self::CACHE)::findOne(['content_type' => $typ . '_md', 'content_id' => $id, 'language' => $ziel]);
        return $eintrag !== null && $eintrag->quelle_hash === (self::SPEICHER)::pruefsumme($text) ? $eintrag->translated_text : $text;
    }

    /** Kurze Texte erkennt die Sprachprobe nicht -- dann gelten sie als deutsch, wie fast alle Team-Texte. */
    private static function spracheVon(string $text): string
    {
        return (self::ERKENNUNG)::erkenne($text) ?? 'de';
    }

    /**
     * Alle Texte eines Teams und seiner Aufgaben in alle Sprachen uebersetzen und speichern. Schon Uebersetztes
     * (gleiche Pruefsumme) kostet keinen KI-Aufruf. Laeuft im Hintergrund (nach dem Speichern) und stuendlich.
     *
     * @return int Zahl der neu uebersetzten Texte
     */
    public static function teamVorbereiten(\nexus\modules\projekte\models\Team $team): int
    {
        if (!class_exists(self::SPEICHER) || !class_exists(self::CACHE) || !Yii::$app->hasModule('nexus-translate')) {
            return 0;
        }
        $stuecke = [];
        foreach (self::TEAM_FELDER as $feld => $typ) {
            $stuecke[] = [$typ, (int)$team->id, (string)$team->$feld];
        }
        foreach (\nexus\modules\projekte\models\TeamAufgabe::find()->where(['team_id' => $team->id])->all() as $a) {
            foreach (self::AUFGABE_FELDER as $feld => $typ) {
                $stuecke[] = [$typ, (int)$a->id, (string)$a->$feld];
            }
        }
        $neu = 0;
        foreach ($stuecke as [$typ, $id, $text]) {
            if (trim($text) === '') {
                continue;
            }
            $von = self::spracheVon($text);
            $hash = (self::SPEICHER)::pruefsumme($text);
            foreach (self::SPRACHEN as $ziel) {
                if ($ziel === $von) {
                    continue;
                }
                $da = (self::CACHE)::findOne(['content_type' => $typ . '_md', 'content_id' => $id, 'language' => $ziel]);
                if ($da !== null && $da->quelle_hash === $hash) {
                    continue;
                }
                try {
                    (self::SPEICHER)::markdown($typ, $id, $text, $ziel, self::TEAM_ZUSATZ);
                    $neu++;
                } catch (\Throwable $e) {
                    Yii::warning('nexus-projekte: Team-Text ' . $typ . ':' . $id . ' nach ' . $ziel . ' nicht uebersetzt: ' . $e->getMessage(), 'nexus-projekte');
                }
            }
        }
        return $neu;
    }

    /** Nach dem Speichern: im Hintergrund uebersetzen (die Warteschlange laeuft jede Minute). */
    public static function teamImHintergrund(\nexus\modules\projekte\models\Team $team): void
    {
        try {
            Yii::$app->queue->push(new \nexus\modules\projekte\jobs\TeamUebersetzen(['teamId' => (int)$team->id]));
        } catch (\Throwable $e) {
            Yii::warning('nexus-projekte: Team-Uebersetzung nicht eingeplant: ' . $e->getMessage(), 'nexus-projekte');
        }
    }
}
