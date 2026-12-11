<?php

namespace nexus\modules\agora\services;

use nexus\modules\agora\models\Antrag;
use Yii;

/**
 * Texte der Agora. Begriffe wie in der OneApp (Uebergabe Abschnitt 1, 12), Anrede "du".
 * Deutsch hier, die uebrigen sechs Portalsprachen in TexteUebersetzt (Etappe 5). Fehlt ein Text: Englisch, dann Deutsch.
 */
class Texte
{
    private const DE = [
        'agora' => 'Agora',
        'modul_beschreibung' => 'Anträge und formelle Beschlüsse des Kreises (Liquid Democracy wie in der N.E.X.U.S. OneApp).',
        'benachrichtigung_kategorie' => 'Neue Anträge, Änderungen, Start und Ergebnis von Abstimmungen in deinen Kreisen.',
        'antrag' => 'Antrag',
        'untertitel' => 'Hier trifft dein Kreis formelle Beschlüsse: Anträge, Diskussion, Abstimmung und ein unveränderliches Ergebnis.',
        'hinweis_kreisuebergreifend' => 'Später gibt es in der N.E.X.U.S. OneApp auch interzelluläre Wahlen, bei denen mehrere Gemeinschaften gemeinsam abstimmen. Bis dahin stimmen wir hier in der Community über kreisübergreifende Fragen in {kreis} ab, in dem alle Mitgestalter sind.',
        'hinweis_projekte' => 'Arbeits-Zwischenbeschlüsse gehören auf die Projekt-Tafeln, formelle Beschlüsse in die Agora.',
        'reiter_aktiv' => 'Aktiv',
        'reiter_abgeschlossen' => 'Abgeschlossen',
        'reiter_meine' => 'Meine',
        'neuer_antrag' => 'Neuer Antrag',
        'leer_aktiv' => 'Aktuell gibt es keine offenen Anträge in diesem Kreis. Sei der Erste, der einen Antrag stellt!',
        'leer_abgeschlossen' => 'Noch keine abgeschlossenen Anträge.',
        'leer_meine' => 'Du hast in diesem Kreis noch keinen Antrag gestellt.',
        'endet_in' => 'Abstimmung endet in {rest}',
        'rest_tage' => '{t} Tagen und {h} Stunden',
        'rest_stunden' => '{h} Stunden und {m} Minuten',
        'rest_minuten' => '{m} Minuten',
        'von' => 'von {name}',
        'einstellungen' => 'Einstellungen',

        'st_DRAFT' => 'Entwurf',
        'st_DISCUSSION' => 'In Diskussion',
        'st_VOTING' => 'Abstimmung',
        'st_VOTING_ENDED' => 'Abgestimmt',
        'st_DECIDED' => 'Entschieden',
        'st_ARCHIVED' => 'Archiviert',
        'st_WITHDRAWN' => 'Zurückgezogen',

        'kat_umwelt' => 'Umwelt', 'kat_finanzen' => 'Finanzen', 'kat_it' => 'IT', 'kat_soziales' => 'Soziales',
        'kat_gesundheit' => 'Gesundheit', 'kat_bildung' => 'Bildung', 'kat_sonstiges' => 'Sonstiges',

        // Buergschaften (Abschnitt 8)
        'reiter_mitgestalter' => 'Mitgestalter',
        'bg_titel' => 'Persönlich getroffen',
        'bg_knopf' => 'Persönlich getroffen? Bestätigen',
        'bg_dialog' => 'Bestätige nur Menschen, die du persönlich getroffen hast – vor Ort oder in einem Video-Call, in dem ihr euch gesehen und miteinander gesprochen habt. Die Mitgestalter deiner Kreise sehen deine Bestätigung; sie schützt vor Mehrfach-Identitäten. Du kannst sie jederzeit zurückziehen.',
        'bg_erklaerung' => 'Persönlich getroffen heißt: vor Ort oder in einem Video-Call, in dem ihr euch gesehen und miteinander gesprochen habt.',
        'bg_zurueckziehen' => 'Bestätigung zurückziehen',
        'bg_f_zurueck' => 'Deine Bestätigung für diesen Menschen zurückziehen?',
        'bg_du_hast' => 'Du hast bestätigt, diesen Menschen persönlich getroffen zu haben.',
        'bg_gespeichert' => 'Du hast {name} als persönlich getroffen bestätigt.',
        'bg_zurueckgezogen' => 'Deine Bestätigung für {name} ist zurückgezogen.',
        'bg_nicht_selbst' => 'Dich selbst kannst du nicht bestätigen.',
        'bg_von_eins' => 'von 1 Mitgestalter bestätigt',
        'bg_von_n' => 'von {n} Mitgestaltern bestätigt',
        'bg_noch_keine' => 'noch nicht persönlich bestätigt',
        'bg_pflicht_an' => 'In diesem Kreis zählt eine Stimme nur mit {n} persönlichen Bestätigungen von Mitgestaltern dieses Kreises.',
        'bg_pflicht_aus' => 'In diesem Kreis gibt es keine Bürgschaftspflicht – jede Stimme zählt.',
        'bg_liste_hilfe' => 'Gezählt werden nur Bestätigungen von Mitgestaltern dieses Kreises. Bestätige nur, wen du persönlich getroffen hast – vor Ort oder in einem Video-Call, in dem ihr euch gesehen und gesprochen habt.',
        'bg_noch_nicht' => 'Noch nicht stimmberechtigt',
        'bg_noch_nicht_text' => 'In dieser Abstimmung zählt eine Stimme nur mit {n} persönlichen Bestätigungen von Mitgestaltern. Du hast {m}. Bitte Mitgestalter, die dich persönlich kennen – auch aus einem Video-Call –, dich zu bestätigen.',
        'bg_zur_liste' => 'Zur Mitgestalter-Liste',
        'einst_buergen' => 'Persönliche Bestätigungen fürs Stimmrecht',
        'einst_buergen_keine' => 'keine',
        'einst_buergen_hilfe' => 'Eine Stimme zählt nur, wenn so viele Mitgestalter die Person persönlich bestätigt haben. Gilt ab der nächsten Abstimmung; Stimmübertragungen zählen dann nicht.',

        // Liquid Democracy (Stimmuebertragung)
        'ld_titel' => 'Liquid Democracy',
        'ld_delegieren' => 'Stimme delegieren an…',
        'ld_waehlen' => '– Person wählen –',
        'ld_knopf' => 'Stimme delegieren',
        'ld_aktiv' => 'Du hast deine Stimme an {name} delegiert.',
        'ld_widerrufen' => 'Widerrufen',
        'ld_f_widerrufen' => 'Übertragung widerrufen? Dann zählt deine Stimme nur, wenn du selbst abstimmst.',
        'ld_f_delegieren' => 'Deine Stimme für diesen Antrag an diese Person übertragen? Sie zählt nur, wenn die Person selbst abstimmt, und wird nicht weitergereicht.',
        'ld_hilfe' => 'Gilt nur für diesen Antrag. Deine Stimme zählt mit der Wahl der Person, wenn sie selbst abstimmt. Stimmt sie nicht ab, verfällt deine Stimme. Sie wird nicht an jemand Drittes weitergereicht. Du kannst jederzeit bis zum Ende widerrufen oder selbst abstimmen.',
        'ld_vorrang' => 'Stimmst du selbst ab, wird deine Übertragung automatisch aufgehoben – deine eigene Stimme hat immer Vorrang.',
        'ld_schon_direkt' => 'Du hast bereits direkt abgestimmt — Delegation nicht mehr möglich.',
        'ld_eingehend_eins' => 'Dir wurde 1 Stimme delegiert.',
        'ld_eingehend' => 'Dir wurden {n} Stimmen delegiert.',
        'ld_empfaenger_hinweis' => 'Wenn du in dieser Abstimmung selbst direkt abstimmst, zählt deine Stimme auch für die Personen, die an dich delegiert haben.',
        'ld_buergschaft' => 'In dieser Abstimmung gilt die Bürgschaftspflicht – Stimmübertragungen werden deshalb nicht gezählt.',
        'ld_uebertragen_von' => 'übertragen von {name}',
        'ue_nicht_selbst' => 'An dich selbst kannst du deine Stimme nicht übertragen.',
        'ue_schon_abgestimmt' => 'Du hast bereits direkt abgestimmt — Delegation nicht mehr möglich.',
        'ue_nur_mitgestalter' => 'Übertragen geht nur zwischen bestätigten Mitgestaltern dieses Kreises.',
        'ue_keine' => 'Du hast keine aktive Übertragung.',
        'ue_nur_abstimmung' => 'Übertragen geht nur, solange die Abstimmung läuft.',
        'ue_nicht_kandidaten' => 'Bei einer Personenwahl gibt es keine Stimmübertragung.',
        'liste_delegiert' => '↪ Stimme übertragen',
        'h_DELEGATION_CREATED' => 'Stimme übertragen: {von} → {an}',
        'h_DELEGATION_REVOKED' => 'Übertragung widerrufen: {von} → {an}',
        'h_DELEGATION_REVOKED_BY_DIRECT_VOTE' => 'Übertragung durch eigene Stimme aufgehoben: {von} → {an}',
        'h_DELEGATION_SUPERSEDED' => 'Übertragung ersetzt: {von} → {an}',
        'h_DELEGATION_EXPIRED' => 'Übertragung verfallen (Empfänger hat nicht abgestimmt): {von} → {an}',
        'h_DELEGATION_INVALIDATED' => 'Übertragung ungültig (nicht stimmberechtigt): {von} → {an}',

        // Kreiskopf
        'kopf_abstimmung' => 'Abstimmung läuft',
        'kopf_abstimmungen' => 'Abstimmungen laufen',
        'kopf_stimm_ab' => 'stimm ab!',
        'kopf_diskussion' => 'Antrag in Diskussion',
        'kopf_titel_fehlt' => 'In der Agora läuft eine Abstimmung, und deine Stimme fehlt noch.',
        'kopf_titel_abstimmung' => 'In der Agora läuft eine Abstimmung.',
        'kopf_titel_diskussion' => 'In der Agora wird ein Antrag diskutiert – rede mit.',
        'zur_diskussion' => 'Zur Diskussion ({n} Beiträge)',
        'zur_diskussion_eins' => 'Zur Diskussion (1 Beitrag)',
        'liste_abgestimmt' => '✓ Du hast abgestimmt',
        'liste_fehlt' => 'Deine Stimme fehlt',
        'liste_beitraege' => '💬 {n}',

        // Formular
        'titel' => 'Titel',
        'beschreibung' => 'Beschreibung',
        'kategorie' => 'Kategorie',
        'kategorie_keine' => '(keine)',
        'abstimmungsart' => 'Abstimmungsart',
        'art_YES_NO_ABSTAIN' => 'Ja / Nein / Enthaltung',
        'art_SINGLE_CHOICE' => 'Auswahl aus Optionen',
        'optionen' => 'Optionen',
        'optionen_hilfe' => 'Mindestens 2 Optionen. Leere Felder werden weggelassen. Gewählt wird genau eine Option (oder Enthaltung).',
        'option_platzhalter' => 'Option {n}',
        'option_hinzufuegen' => 'Option hinzufügen',
        'optionen_mindestens' => 'Bei „Auswahl aus Optionen“ braucht es mindestens 2 Optionen.',
        'optionen_hoechstens' => 'Höchstens {n} Optionen.',
        'optionen_doppelt' => 'Zwei Optionen haben denselben Text.',
        'wahl_fehlt_option' => 'Bitte wähle eine Option oder Enthaltung.',
        'gewinner' => 'Gewählt: {option}',
        'stimmen_option' => '{n} Stimmen',
        'stimmen_option_eins' => '1 Stimme',
        'enthaltungen' => 'Enthaltungen: {n}',
        'stichwahl_link' => 'Zur Stichwahl: {titel}',
        'ursprung_link' => 'Diese Stichwahl folgt aus: {titel}',
        'als_entwurf' => 'Als Entwurf speichern',
        'entwurf_hinweis' => 'Dein Antrag wird zunächst als Entwurf gespeichert. Erst wenn du ihn „zur Diskussion stellst“, wird er für andere Mitgestalter sichtbar.',
        'abbrechen' => 'Abbrechen',
        'zurueck' => 'Zurück zur Agora',
        'entwurf_bearbeiten' => 'Entwurf bearbeiten',
        'antrag_bearbeiten' => 'Antrag bearbeiten',
        'grund' => 'Grund der Änderung (freiwillig)',
        'aenderung_speichern' => 'Änderung speichern',
        'bearbeiten_hinweis' => 'Jede Änderung wird mit Version und Grund festgehalten, alle Mitgestalter werden benachrichtigt.',

        // Antragsseite
        'details' => 'Details',
        'diskussion' => 'Diskussion',
        'historie' => 'Historie',
        'status' => 'Status',
        'version' => 'Version {v}',
        'edits_anzeigen' => 'Edit-Historie anzeigen ({n} Änderungen)',
        'edit_eine' => 'Edit-Historie anzeigen (1 Änderung)',
        'zeitplan' => 'Zeitplan',
        'z_erstellt' => 'Erstellt',
        'z_diskussion' => 'Zur Diskussion gestellt',
        'z_gestartet' => 'Abstimmung gestartet',
        'z_endet' => 'Abstimmung endet',
        'z_entschieden' => 'Entschieden',
        'z_archiviert' => 'Archiviert',
        'z_zurueckgezogen' => 'Zurückgezogen',
        'k_diskussion' => 'Zur Diskussion stellen',
        'k_bearbeiten' => 'Bearbeiten',
        'k_loeschen' => 'Entwurf löschen',
        'k_zurueckziehen' => 'Zurückziehen',
        'k_starten' => 'Abstimmung starten',
        'k_archivieren' => 'Archivieren',
        'f_diskussion' => 'Antrag zur Diskussion stellen? Danach sehen ihn alle Mitgestalter des Kreises und werden benachrichtigt.',
        'f_loeschen' => 'Diesen Entwurf endgültig löschen?',
        'f_zurueckziehen' => 'Antrag zurückziehen? Er bleibt sichtbar, mit dem Vermerk „Zurückgezogen“. Das lässt sich nicht rückgängig machen.',
        'f_starten' => 'Abstimmung jetzt starten? Sie läuft 7 Tage. Danach lässt sich der Text NICHT mehr ändern, und wer erst später dem Kreis beitritt, stimmt nicht mit.',
        'f_archivieren' => 'Antrag archivieren?',
        'entwurf_nur_du' => 'Entwurf – nur du siehst ihn.',
        'zurueckgezogen_hinweis' => 'Dieser Antrag wurde zurückgezogen.',

        // Abstimmen
        'abstimmen' => 'Abstimmen',
        'ja' => 'Ja', 'nein' => 'Nein', 'enthaltung' => 'Enthaltung',
        'begruendung' => 'Begründung (optional)',
        'begruendung_platzhalter' => 'Warum stimmst du so?',
        'stimme_abgeben' => 'Stimme abgeben',
        'stimme_aktualisieren' => 'Stimme aktualisieren',
        'schon_abgestimmt' => 'Du hast bereits abgestimmt — du kannst deine Wahl noch ändern.',
        'deine_stimme' => 'Deine Stimme: {wahl}',
        'zaehler' => '{n} von {m} Mitgestaltern haben abgestimmt (Quorum: 50 %)',
        'spaeter_beigetreten' => 'Du warst beim Start dieser Abstimmung noch nicht als Mitgestalter eingetragen. Deine Stimme wird deshalb nicht gezählt.',
        'nicht_mitglied_sicht' => 'Du bist kein Mitgestalter dieses Kreises. Du siehst nur die Summen.',
        'stimme_gespeichert' => 'Deine Stimme ist gespeichert.',
        'wahl_fehlt' => 'Bitte wähle Ja, Nein oder Enthaltung.',

        // Ergebnis
        'ergebnis' => 'Ergebnis',
        'e_approved' => 'Angenommen',
        'e_rejected' => 'Abgelehnt',
        'e_invalid' => 'Ungültig',
        'e_offen' => 'noch offen',
        'r_NO_VALID_VOTES' => 'Es wurden keine gültigen Stimmen abgegeben.',
        'r_QUORUM_NOT_MET' => 'Das Quorum von 50 % wurde nicht erreicht.',
        'r_ALL_ABSTAIN' => 'Es gab nur Enthaltungen.',
        'r_TIE_REQUIRES_RUNOFF' => 'Gleichstand an der Spitze – eine Stichwahl ist nötig.',
        'r_rejected_gleich' => 'Veränderung braucht klare Zustimmung.',
        'beteiligung' => 'Beteiligung: {p} % ({n} Stimmen von {m} Stimmberechtigten)',
        'beteiligung_eins' => 'Beteiligung: {p} % ({n} Stimme von {m} Stimmberechtigten)',
        'beteiligung_eine_person' => 'Beteiligung: {p} % ({n} Stimme von 1 stimmberechtigten Person)',
        'keine_stimmen' => 'Keine Stimmen abgegeben',
        'stimmen_je' => 'Ja: {ja} · Nein: {nein} · Enthaltung: {enth}',
        'wer_wie' => 'Wer hat wie abgestimmt',
        'noch_niemand' => 'Noch hat niemand abgestimmt.',
        'beschluss_hash' => 'Beschlussprotokoll {kurz}',

        // Historie
        'historie_hinweis' => 'Diese Historie ist unveränderlich — sie ist das Gedächtnis unserer Demokratie.',
        'h_PROPOSAL_CREATED' => 'Antrag zur Diskussion gestellt',
        'h_PROPOSAL_EDITED' => 'Antrag bearbeitet (Version {vb} → {va})',
        'h_PROPOSAL_STATUS_CHANGED' => 'Status: {von} → {nach}',
        'h_PROPOSAL_WITHDRAWN' => 'Antrag zurückgezogen',
        'h_VOTE_CAST' => 'Stimme abgegeben',
        'h_VOTE_CHANGED' => 'Stimme geändert',
        'h_RESULT_CALCULATED' => 'Ergebnis ausgezählt: {ergebnis}',
        'h_PROPOSAL_ARCHIVED' => 'Antrag archiviert',
        'h_sonst' => '{typ}',
        'edit_verlauf' => 'Bearbeitungsverlauf',
        'edit_grund' => 'Grund: {grund}',
        'edit_vorher' => 'Vorher',
        'edit_nachher' => 'Nachher',

        // Einstellungen
        'einst_titel' => 'Agora-Einstellungen des Kreises',
        'einst_warte' => 'Wartezeit in Tagen',
        'einst_warte_hilfe' => 'Gilt doppelt: Neue Mitgestalter dürfen erst nach so vielen Tagen Anträge stellen, und eine Abstimmung darf erst starten, wenn die Diskussion so lange lief. 0 = keine Wartezeit.',
        'einst_nur_gruender' => 'Diese Einstellungen ändert nur die Person, der der Kreis gehört.',
        'speichern' => 'Speichern',
        'gespeichert' => 'Gespeichert.',

        // Regeln/Fehler
        'nur_mitgestalter' => 'Das dürfen nur bestätigte Mitgestalter dieses Kreises.',
        'noch_warten_anlegen' => 'In diesem Kreis dürfen Mitgestalter erst nach {n} Tagen Anträge stellen.',
        'noch_warten_starten' => 'Die Diskussion muss in diesem Kreis mindestens {n} Tage laufen. Die Abstimmung kann ab {wann} starten.',
        'nicht_erlaubt' => 'Dieser Schritt ist für dich oder in diesem Zustand nicht möglich.',
        'nicht_stimmberechtigt' => 'Du bist in dieser Abstimmung nicht stimmberechtigt, oder sie ist schon beendet.',

        // Etappe 5: Hilfe-Symbole (Texte nach der OneApp, lib/l10n/app_*.arb; Begriffe des Portals: Kreis, Mitgestalter)
        'hilfe_label' => 'Was heißt das?',
        'hilfe_agora' => 'Die Agora ist der Ort der demokratischen Mitbestimmung – benannt nach dem Versammlungsplatz im alten Griechenland. Hier kann jeder Mitgestalter des Kreises Anträge einbringen, diskutieren und abstimmen. Gemeinsam entscheidet der Kreis, nicht eine einzelne Person.',
        'hilfe_antrag' => 'Ein Antrag ist ein Vorschlag, über den der Kreis gemeinsam entscheidet. Jeder Mitgestalter kann einen Antrag einbringen – zum Beispiel für eine neue Regel, ein gemeinsames Projekt oder eine wichtige Entscheidung. Erst wird diskutiert, dann abgestimmt.

Dein Antrag wird zunächst als Entwurf gespeichert. Erst wenn du ihn zur Diskussion stellst, sehen ihn die anderen.',
        'hilfe_status' => 'Ein Antrag durchläuft mehrere Phasen: „Entwurf“ – noch nicht veröffentlicht. „Diskussion“ – alle können ihre Meinung einbringen. „Abstimmung“ – jetzt zählen die Stimmen (7 Tage). „Entschieden“ – das Ergebnis steht fest. „Archiviert“ – der Antrag ist abgeschlossen. „Zurückgezogen“ – die Person, die ihn gestellt hat, hat ihn vor der Abstimmung zurückgenommen.',
        'hilfe_quorum' => 'Das Quorum ist der Mindestanteil an Mitgestaltern, der abstimmen muss, damit ein Ergebnis gültig ist. In der Agora ist das die Hälfte der Stimmberechtigten; Enthaltungen zählen mit. Wenn zu wenige abstimmen, wird der Antrag als „Ungültig“ gewertet – nicht weil die Mehrheit dagegen ist, sondern weil die Beteiligung zu gering war.',
        'hilfe_transparent' => 'Bei uns ist jede Abstimmung transparent: Wer wie abgestimmt hat, ist für alle Mitgestalter des Kreises sichtbar. Das schafft Vertrauen und verhindert Manipulation. Du kannst deine Stimme ändern, solange die Abstimmung läuft – es zählt die letzte.',
        'hilfe_begruendung' => 'Eine Begründung hilft deinem Kreis zu verstehen, warum du so abstimmst. Sie ist freiwillig, aber wertvoll – besonders bei knappen Entscheidungen. Deine Begründung steht bei „Wer hat wie abgestimmt“.',
        'hilfe_bearbeiten' => 'Während der Diskussion kann der Antrag noch angepasst werden – zum Beispiel um Tippfehler zu korrigieren oder Argumente zu schärfen. Alle Änderungen werden hier festgehalten, damit jeder nachvollziehen kann, wie der Antrag sich entwickelt hat. Sobald die Abstimmung läuft, ist der Text fest.',
        'hilfe_historie' => 'Die Historie ist unveränderlich. Jede Aktion – vom ersten Entwurf bis zur Entscheidung – wird dauerhaft gespeichert. Das ist das Gedächtnis unserer Gemeinschaft: transparent, nachvollziehbar und manipulationssicher.',
        'hilfe_zurueckziehen' => 'Als Ersteller kannst du deinen Antrag zurückziehen – solange die Abstimmung noch nicht begonnen hat. Zurückgezogene Anträge werden nicht gelöscht, sondern als „Zurückgezogen“ markiert und in der Historie festgehalten.',
        'hilfe_stichwahl' => '„Ja / Nein / Enthaltung“: Angenommen ist der Antrag mit mehr Ja als Nein. „Auswahl aus Optionen“: Es gewinnt die Möglichkeit mit den meisten Stimmen. Liegen zwei oder mehr vorn gleichauf, ist das Ergebnis ungültig, und das Portal legt von selbst eine Stichwahl nur zwischen ihnen an. In jedem Fall muss das Quorum erreicht werden.',
        'hilfe_uebertragen' => 'Du kannst deine Stimme zu diesem Antrag an einen anderen Mitgestalter des Kreises übertragen. Diese Person stimmt dann auch in deinem Namen ab – mit derselben Wahl, die sie selbst trifft.

Wichtige Regeln:
• Die Übertragung gilt nur für diesen einen Antrag.
• Du kannst sie jederzeit während der Abstimmung widerrufen.
• Stimmst du doch selbst ab, wird deine Übertragung automatisch aufgehoben.
• Stimmt die Person selbst nicht ab, verfällt deine Stimme – sie wird nicht weitergereicht.',
        'hilfe_eingehend' => 'Andere Mitgestalter haben dir ihre Stimme übertragen. Wenn du in dieser Abstimmung selbst abstimmst, zählt deine Stimme auch für sie.

Wichtige Regeln:
• Wenn du nicht selbst abstimmst, verfallen die übertragenen Stimmen.
• Du kannst die Übertragung nicht widerrufen – das kann nur die Person, die übertragen hat.
• Du triffst deine eigene Wahl – die übertragenen Stimmen zählen mit dir.',
        'hilfe_buergschaft' => 'Mit „Persönlich getroffen“ bestätigst du, dass du einen Menschen wirklich kennst – vor Ort oder aus einem Video-Call, in dem ihr euch gesehen und miteinander gesprochen habt. Das schützt vor Mehrfach-Identitäten und ist ein erster Schritt zum Netz des Vertrauens (Web of Trust) der OneApp.

Ein Kreis kann festlegen, dass eine Stimme nur mit 1, 2 oder 3 solchen Bestätigungen zählt; dann werden Stimmübertragungen nicht gezählt. Deine Bestätigungen sehen die Mitgestalter deiner Kreise, und du kannst sie jederzeit zurückziehen.',
        'hilfe_export' => 'Lädt alles aus der Agora dieses Kreises als Datei herunter (Anträge, Stimmen, Übertragungen, Bestätigungen, Historie, Beschlüsse) – für den späteren Umzug in die N.E.X.U.S. OneApp. Entwürfe und E-Mail-Adressen sind nicht dabei.',
        'export' => 'Export',
        'keine_rechte' => 'Das darfst du hier nicht.',

        // Benachrichtigungen (Uebergabe Abschnitt 11)
        'n_AntragNeu' => 'Neuer Antrag: {wer}: {titel}',
        'n_AntragBearbeitet' => 'Antrag bearbeitet: {wer} hat {titel} bearbeitet',
        'n_AbstimmungGestartet' => '🗳️ Abstimmung gestartet: {titel}',
        'n_AbstimmungBeendet' => 'Abstimmung beendet: {titel}: {ergebnis}',
    ];

    public static function t(string $schluessel, array $werte = []): string
    {
        $sprache = self::sprache();
        $text = ($sprache === 'de' ? null : (TexteUebersetzt::TEXTE[$sprache][$schluessel] ?? TexteUebersetzt::TEXTE['en'][$schluessel] ?? null))
            ?? self::DE[$schluessel] ?? $schluessel;
        return $werte === [] ? $text : strtr($text, array_map('strval', $werte));
    }

    public static function status(string $status): string
    {
        return self::t('st_' . $status);
    }

    public static function ergebnis(Antrag $a): string
    {
        return $a->resultSummary === null ? self::t('e_offen') : self::t('e_' . $a->resultSummary);
    }

    public static function sprache(): string
    {
        return substr((string)Yii::$app->language, 0, 2);
    }
}
