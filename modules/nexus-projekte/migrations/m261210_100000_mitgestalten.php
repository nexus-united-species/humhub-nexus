<?php

use humhub\components\Migration;

/**
 * Mitgestalten (10.12.2026): Aufgaben der Teams werden konkret -- ein Satz, was zu tun ist, welche Faehigkeit
 * gebraucht wird und welche Archetypen passen (z. B. "erzaehler,brueckenbauer"). Anfragen, auf die niemand
 * antwortet, werden nach 3 Tagen erinnert und nach 7 Tagen an das Community-Team gegeben. Wer mithelfen will,
 * kann anbieten, die Koordination zu uebernehmen.
 *
 * Bereits offene Anfragen gelten als erinnert, sonst bekaeme jemand nach Wochen ploetzlich "wir melden uns bald".
 */
class m261210_100000_mitgestalten extends Migration
{
    public function safeUp()
    {
        $this->safeAddColumn('nexus_team_aufgabe', 'beschreibung', $this->string(500)->null());
        $this->safeAddColumn('nexus_team_aufgabe', 'faehigkeit', $this->string(190)->null());
        $this->safeAddColumn('nexus_team_aufgabe', 'archetypen', $this->string(100)->null());
        $this->safeAddColumn('nexus_team_mitglied', 'koordination_angebot', $this->boolean()->notNull()->defaultValue(false));
        $this->safeAddColumn('nexus_team_mitglied', 'erinnert_am', $this->dateTime()->null());
        $this->safeAddColumn('nexus_team_mitglied', 'eskaliert_am', $this->dateTime()->null());
        $this->update('nexus_team_mitglied', ['erinnert_am' => date('Y-m-d H:i:s'), 'eskaliert_am' => date('Y-m-d H:i:s')], ['status' => 'angefragt']);
    }

    public function safeDown()
    {
        foreach (['beschreibung', 'faehigkeit', 'archetypen'] as $s) {
            $this->safeDropColumn('nexus_team_aufgabe', $s);
        }
        foreach (['koordination_angebot', 'erinnert_am', 'eskaliert_am'] as $s) {
            $this->safeDropColumn('nexus_team_mitglied', $s);
        }
    }
}
