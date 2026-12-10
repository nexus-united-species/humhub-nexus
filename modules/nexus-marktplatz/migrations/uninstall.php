<?php

use humhub\components\Migration;

class uninstall extends Migration
{
    public function up()
    {
        foreach (['nexus_markt_abo', 'nexus_markt_meldung', 'nexus_markt_merk', 'nexus_markt_bild', 'nexus_markt_anzeige_waehrung', 'nexus_markt_anzeige', 'nexus_markt_waehrung', 'nexus_markt_kategorie'] as $t) {
            $this->safeDropTable($t);
        }
    }

    public function down()
    {
        return false;
    }
}
