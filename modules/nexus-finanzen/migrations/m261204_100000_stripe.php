<?php

use humhub\components\Migration;

/**
 * Stripe-Zahlungen kommen automatisch herein (stuendlicher Abgleich). "stripe_id" ist die Kennung der Zahlung
 * bei Stripe (ch_...) und verhindert, dass dieselbe Zahlung zweimal gebucht wird.
 */
class m261204_100000_stripe extends Migration
{
    public function safeUp()
    {
        $this->addColumn('nexus_fin_eingang', 'stripe_id', $this->string(64)->null());
        $this->createIndex('ux-nexus_fin_eingang-stripe_id', 'nexus_fin_eingang', 'stripe_id', true);
    }

    public function safeDown()
    {
        $this->dropIndex('ux-nexus_fin_eingang-stripe_id', 'nexus_fin_eingang');
        $this->dropColumn('nexus_fin_eingang', 'stripe_id');
    }
}
