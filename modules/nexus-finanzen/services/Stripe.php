<?php

namespace nexus\modules\finanzen\services;

use nexus\modules\finanzen\models\Eingang;
use nexus\modules\finanzen\Module;
use RuntimeException;
use Yii;

/**
 * Stripe-Zahlungen automatisch als Eingang buchen.
 *
 * Bewusst ABFRAGEN statt Webhook: das Portal fragt stuendlich die Zahlungen der letzten Tage ab. Verpasste
 * Meldungen gibt es so nicht, und es braucht nur EINEN Schluessel -- einen eingeschraenkten Stripe-Schluessel,
 * der nur lesen darf (Zahlungen + Guthaben). Er steht in den Moduleinstellungen und wird nie angezeigt.
 *
 * Ko-fi laeuft ueber dasselbe Stripe-Konto und kommt schon ueber den Ko-fi-Webhook herein. Zahlungen, die
 * eine Plattform (Ko-fi) ausgeloest hat, tragen bei Stripe ein "application"-Feld -- die werden uebersprungen,
 * ebenso alles, was in Beschreibung oder Metadaten "Ko-fi" nennt. Was uebersprungen wird, zeigt der Abgleich an.
 *
 * Gebucht wird, was wirklich ankommt (nach Stripe-Gebuehr, aus der Guthaben-Buchung); brutto und Gebuehr
 * stehen in der Notiz. Keine Namen, keine E-Mail-Adressen.
 */
class Stripe
{
    private const API = 'https://api.stripe.com/v1/';
    /** Feste API-Fassung: in neueren Fassungen fehlt "invoice" an der Zahlung (monatlich/einmalig). */
    private const FASSUNG = '2024-06-20';
    public const STUENDLICH_TAGE = 7;

    public static function schluessel(): string
    {
        $m = Module::instanz();
        return $m === null ? '' : trim((string)$m->settings->get('stripeSchluessel', ''));
    }

    public static function eingerichtet(): bool
    {
        return self::schluessel() !== '';
    }

    /**
     * @param int $seit Unix-Zeit: Zahlungen ab diesem Zeitpunkt
     * @param bool $echt false = nur zeigen, nichts buchen
     * @return array{neu: array, kofi: array, schon: int, uebersprungen: array, erstattet: array}
     */
    public static function abgleichen(int $seit, bool $echt = true): array
    {
        $ergebnis = ['neu' => [], 'kofi' => [], 'schon' => 0, 'uebersprungen' => [], 'erstattet' => []];
        $nach = null;
        do {
            $seite = self::holen('charges', array_filter([
                'limit' => 100, 'created[gte]' => $seit, 'starting_after' => $nach, 'expand[]' => 'data.balance_transaction',
            ], fn($v) => $v !== null));
            foreach ($seite['data'] ?? [] as $zahlung) {
                self::einzeln($zahlung, $echt, $ergebnis);
                $nach = $zahlung['id'];
            }
        } while (!empty($seite['has_more']) && $nach !== null);

        if ($echt && ($ergebnis['uebersprungen'] !== [] || $ergebnis['erstattet'] !== [])) {
            Buchung::hinweisAnVerantwortliche(self::hinweis($ergebnis));
        }
        if ($echt) {
            Module::instanz()->settings->set('stripeLetzterAbgleich', date('Y-m-d H:i'));
            Module::instanz()->settings->set('stripeFehler', '');
        }
        return $ergebnis;
    }

    private static function einzeln(array $z, bool $echt, array &$ergebnis): void
    {
        if (($z['status'] ?? '') !== 'succeeded' || empty($z['paid'])) {
            return;
        }
        $zeile = self::zeile($z);
        if (self::istKofi($z)) {
            $ergebnis['kofi'][] = $zeile;
            return;
        }
        $vorhanden = Eingang::findOne(['stripe_id' => $z['id']]);
        if ($vorhanden !== null) {
            $ergebnis['schon']++;
            if ((int)($z['amount_refunded'] ?? 0) > 0 && !str_contains((string)$vorhanden->notiz, 'erstattet')) {
                $ergebnis['erstattet'][] = $zeile;
                if ($echt) {
                    $vorhanden->notiz = mb_substr(trim($vorhanden->notiz . ' · bei Stripe erstattet: ' . Geld::zeigen((int)$z['amount_refunded'], true)), 0, 250);
                    $vorhanden->save(false, ['notiz']);
                }
            }
            return;
        }
        if (strtolower((string)($z['currency'] ?? '')) !== 'eur') {
            $ergebnis['uebersprungen'][] = $zeile + ['grund' => 'andere Währung'];
            return;
        }
        $brutto = (int)$z['amount'] - (int)($z['amount_refunded'] ?? 0);
        if ($brutto <= 0) {
            return; // ganz erstattet: kein Geld angekommen
        }
        $bt = is_array($z['balance_transaction'] ?? null) ? $z['balance_transaction'] : null;
        $gebuehr = $bt !== null ? (int)$bt['fee'] : null;
        $netto = $bt !== null ? (int)$bt['net'] - (int)($z['amount_refunded'] ?? 0) : $brutto;
        $zeile['netto'] = $netto;
        $ergebnis['neu'][] = $zeile;
        if ($echt) {
            Buchung::vonStripe($z['id'], $zeile['datum'], $netto, sprintf('Stripe %s · brutto %s, Gebühr %s',
                $zeile['art'], Geld::zeigen($brutto, true), $gebuehr !== null ? Geld::zeigen($gebuehr, true) : 'unbekannt (brutto gebucht)'));
        }
    }

    /** Von Ko-fi ausgeloest? (Plattform-Zahlung oder "Ko-fi" in Beschreibung/Metadaten) */
    public static function istKofi(array $z): bool
    {
        if (!empty($z['application'])) {
            return true;
        }
        $text = implode(' ', [$z['description'] ?? '', $z['statement_descriptor'] ?? '', $z['calculated_statement_descriptor'] ?? '',
            json_encode($z['metadata'] ?? [])]);
        return (bool)preg_match('/ko-?fi/i', $text);
    }

    private static function zeile(array $z): array
    {
        $datum = (new \DateTime('@' . (int)$z['created']))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y-m-d');
        return ['id' => $z['id'], 'datum' => $datum, 'brutto' => (int)$z['amount'], 'art' => !empty($z['invoice']) ? 'monatlich' : 'einmalig'];
    }

    private static function hinweis(array $e): string
    {
        $zeilen = [];
        foreach ($e['uebersprungen'] as $z) {
            $zeilen[] = sprintf('- %s, %s: nicht gebucht (%s) – bitte von Hand in Euro erfassen', $z['datum'], Geld::zeigen($z['brutto'], true), $z['grund']);
        }
        foreach ($e['erstattet'] as $z) {
            $zeilen[] = sprintf('- %s, %s: wurde bei Stripe (teilweise) erstattet – der Eingang im Portal ist noch gebucht, bitte prüfen', $z['datum'], Geld::zeigen($z["brutto"], true));
        }
        return "Stripe-Abgleich – bitte ansehen:\n" . implode("\n", $zeilen);
    }

    private static function holen(string $pfad, array $werte): array
    {
        $schluessel = self::schluessel();
        if ($schluessel === '') {
            throw new RuntimeException('Kein Stripe-Schlüssel hinterlegt (Verwalten → Einstellungen).');
        }
        $ch = curl_init(self::API . $pfad . '?' . http_build_query($werte));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $schluessel, 'Stripe-Version: ' . self::FASSUNG],
        ]);
        $antwort = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $fehler = curl_error($ch);
        curl_close($ch);
        if ($antwort === false) {
            throw new RuntimeException('Stripe nicht erreichbar: ' . $fehler);
        }
        $daten = json_decode((string)$antwort, true);
        if ($code !== 200 || !is_array($daten)) {
            $text = is_array($daten) ? (string)($daten['error']['message'] ?? '') : '';
            throw new RuntimeException('Stripe antwortet mit Fehler ' . $code . ($text !== '' ? ': ' . $text : ''));
        }
        return $daten;
    }

    /** Stuendlich aus dem Cron: Fehler nur merken (Anzeige in den Einstellungen), nie die anderen Cron-Aufgaben stoeren. */
    public static function stuendlich(): void
    {
        if (!self::eingerichtet()) {
            return;
        }
        try {
            self::abgleichen(time() - self::STUENDLICH_TAGE * 86400);
        } catch (\Throwable $e) {
            Yii::error('Stripe-Abgleich: ' . $e->getMessage(), 'nexus-finanzen');
            Module::instanz()->settings->set('stripeFehler', date('Y-m-d H:i') . ' – ' . mb_substr($e->getMessage(), 0, 200));
        }
    }
}
