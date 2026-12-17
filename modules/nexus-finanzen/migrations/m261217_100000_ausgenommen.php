<?php

use humhub\components\Migration;

/**
 * Eingaenge, die kein Geld fuer die Finanzierung sind (z. B. Kalender-Verkauf ueber Ko-fi/Stripe): "ausgenommen"
 * traegt den Grund. Solche Eingaenge zaehlen nirgends mit (Ampel, Spendenbalken, Topf, oeffentliche Zahlen), bleiben
 * aber stehen -- Stripe wuerde eine geloeschte Zahlung beim naechsten Abgleich ohnehin neu buchen.
 */
class m261217_100000_ausgenommen extends Migration
{
    public function safeUp()
    {
        $this->addColumn('nexus_fin_eingang', 'ausgenommen', $this->string(60)->null());
    }

    public function safeDown()
    {
        $this->dropColumn('nexus_fin_eingang', 'ausgenommen');
    }
}
