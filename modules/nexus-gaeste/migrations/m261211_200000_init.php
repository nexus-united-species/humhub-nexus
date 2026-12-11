<?php

use yii\db\Migration;

/**
 * Ein Gast = ein Konto + diese Zeile. Der Schluessel steht nur als SHA-256 da (der Link selbst wird nie gespeichert):
 * wer den Link verliert, bekommt einen neuen, der alte gilt dann nicht mehr.
 */
class m261211_200000_init extends Migration
{
    public function safeUp()
    {
        $this->createTable('nexus_gast', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'space_id' => $this->integer()->notNull(),
            'eingeladen_von' => $this->integer()->null(),
            'schluessel_hash' => $this->char(64)->notNull(),
            'gueltig_bis' => $this->dateTime()->notNull(),
            'widerrufen_am' => $this->dateTime()->null(),
            'widerrufen_von' => $this->integer()->null(),
            'charta_am' => $this->dateTime()->null(),
            'letzter_besuch' => $this->dateTime()->null(),
            'aufgestiegen_am' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull(),
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->createIndex('ux_nexus_gast_user', 'nexus_gast', 'user_id', true);
        $this->createIndex('ux_nexus_gast_schluessel', 'nexus_gast', 'schluessel_hash', true);
        $this->createIndex('ix_nexus_gast_space', 'nexus_gast', 'space_id');
        $this->addForeignKey('fk_nexus_gast_user', 'nexus_gast', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_nexus_gast_space', 'nexus_gast', 'space_id', 'space', 'id', 'CASCADE', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('nexus_gast');
    }
}
