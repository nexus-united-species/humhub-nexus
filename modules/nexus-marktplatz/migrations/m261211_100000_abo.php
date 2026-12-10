<?php

use humhub\components\Migration;

/** Suchauftraege "Benachrichtige mich bei neuen passenden Anzeigen" (Stufe 2, 10.12.2026) */
class m261211_100000_abo extends Migration
{
    public function safeUp()
    {
        $this->safeCreateTable('nexus_markt_abo', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'art' => $this->string(10)->notNull()->defaultValue(''),
            'kategorie_id' => $this->integer()->null(),
            'waehrung_id' => $this->integer()->null(),
            'wort' => $this->string(80)->notNull()->defaultValue(''),
            'ort' => $this->string(120)->notNull()->defaultValue(''),
            'lat' => $this->decimal(8, 4)->null(),
            'lng' => $this->decimal(8, 4)->null(),
            'km' => $this->integer()->notNull()->defaultValue(50),
            'erstellt_am' => $this->dateTime()->notNull(),
            'gemeldet_n' => $this->integer()->notNull()->defaultValue(0),
        ]);
        $this->safeCreateIndex('idx_nx_markt_abo_user', 'nexus_markt_abo', 'user_id');
    }

    public function safeDown()
    {
        $this->safeDropTable('nexus_markt_abo');
    }
}
