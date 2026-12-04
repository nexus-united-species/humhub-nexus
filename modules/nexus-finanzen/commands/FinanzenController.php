<?php

namespace nexus\modules\finanzen\commands;

use nexus\modules\finanzen\services\Geld;
use nexus\modules\finanzen\services\Stripe;
use Throwable;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Finanzierungs-Ampel auf der Konsole (als Web-Server-Benutzer, /app/yii):
 *
 *   yii finanzen/stripe --seit=2026-10-01          zeigen, welche Stripe-Zahlungen gebucht wuerden
 *   yii finanzen/stripe --seit=2026-10-01 --echt   buchen (dieselbe Zahlung nie doppelt)
 *
 * Fuer den einmaligen Nachtrag frueherer Zahlungen; laufend holt der stuendliche Cron die letzten 7 Tage.
 */
class FinanzenController extends Controller
{
    /** @var string Zahlungen ab diesem Tag (JJJJ-MM-TT) */
    public $seit = '';

    /** @var bool wirklich buchen (sonst nur zeigen) */
    public $echt = false;

    public function options($actionID)
    {
        return ['seit', 'echt'];
    }

    public function actionStripe(): int
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$this->seit)) {
            $this->stderr("Bitte --seit=JJJJ-MM-TT angeben.\n");
            return ExitCode::USAGE;
        }
        $seit = (new \DateTime($this->seit . ' 00:00:00', new \DateTimeZone('Europe/Berlin')))->getTimestamp();
        try {
            $e = Stripe::abgleichen($seit, (bool)$this->echt);
        } catch (Throwable $x) {
            $this->stderr('Fehler: ' . $x->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $zeigen = function (string $titel, array $liste, bool $netto = false): void {
            $summe = 0;
            $this->stdout(sprintf("\n%s (%d)\n", $titel, count($liste)));
            foreach ($liste as $z) {
                $betrag = $netto ? $z['netto'] : $z['brutto'];
                $summe += $betrag;
                $this->stdout(sprintf("  %s  %10s  %-9s %s%s\n", $z['datum'], Geld::zeigen($betrag, true), $z['art'], $z['id'],
                    isset($z['grund']) ? '  (' . $z['grund'] . ')' : ''));
            }
            $this->stdout(sprintf("  Summe: %s\n", Geld::zeigen($summe, true)));
        };
        $zeigen($this->echt ? 'Neu gebucht (netto)' : 'Würde gebucht (netto)', $e['neu'], true);
        $zeigen('Übersprungen, weil von Ko-fi (brutto)', $e['kofi']);
        $zeigen('Nicht gebucht, andere Währung (brutto)', $e['uebersprungen']);
        $zeigen('Schon gebucht, aber bei Stripe erstattet (brutto)', $e['erstattet']);
        $this->stdout(sprintf("\nSchon vorhanden: %d\n%s\n", $e['schon'], $this->echt ? 'Gebucht.' : 'Nur gezeigt. Mit --echt buchen.'));
        return ExitCode::OK;
    }
}
