<?php

namespace nexus\modules\finanzen\services;

use Yii;
use yii\caching\TagDependency;

/**
 * Zahlen fuer den Spendenbalken (oben auf jeder Seite) und fuer die Webseite (oeffentliche Zahlen, Feld "balken").
 *
 * Monatsziel = alle freigegebenen laufenden Kosten aus Grundbetrieb + Projektkoordination (Beschluss Sitzung
 * Kreis 1, Dez. 2026: "Monatsziel ~2.600 €"); Zusaetzliche Dienste (Nova) und der Entwicklungsfonds gehoeren
 * bewusst nicht dazu. "Eingegangen" = Spenden, die in diesem Monat eingegangen sind (Ko-fi, Stripe, von Hand).
 * Der Vormonat steht dabei, weil Anfang des Monats sonst nur ein fast leerer Balken zu sehen waere.
 *
 * Zwischengespeichert (10 Minuten), damit nicht jede Seite die ganze Ampel rechnet; jeder neue oder
 * geloeschte Eingang macht den Zwischenspeicher sofort ungueltig.
 */
class Balken
{
    public const BEREICHE = ['grund', 'koordination'];
    private const TAG = 'nexus-finanzen-balken';

    /** @return array{monat: string, ziel: int, eingegangen: int, noch: int, prozent: int, vormonat: string, vormonat_eingegangen: int} */
    public static function zahlen(?string $monat = null): array
    {
        $monat = Geld::monat($monat);
        $schluessel = self::TAG . '-' . $monat;
        $zahlen = Yii::$app->cache->get($schluessel);
        if (is_array($zahlen)) {
            return $zahlen;
        }
        $stand = new Stand($monat);
        $ziel = 0;
        foreach (self::BEREICHE as $b) {
            $ziel += $stand->bereich($b, $monat)['freigegeben'];
        }
        $eingegangen = $stand->summen($monat)['im_monat'];
        $vormonat = Geld::vorMonat($monat);
        $zahlen = [
            'monat' => $monat,
            'ziel' => $ziel,
            'eingegangen' => $eingegangen,
            'noch' => max(0, $ziel - $eingegangen),
            'prozent' => $ziel > 0 ? min(100, (int)floor(100 * $eingegangen / $ziel)) : 0,
            'vormonat' => $vormonat,
            'vormonat_eingegangen' => $stand->summen($vormonat)['im_monat'],
        ];
        Yii::$app->cache->set($schluessel, $zahlen, 600, new TagDependency(['tags' => self::TAG]));
        return $zahlen;
    }

    public static function veraltet(): void
    {
        TagDependency::invalidate(Yii::$app->cache, self::TAG);
    }
}
