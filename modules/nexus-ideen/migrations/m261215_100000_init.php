<?php

use humhub\components\Migration;

/**
 * Ideenwand: Zettel (Inhalt des Kreises, damit Kommentare, Gefaellt mir und Reaktionen wie gewohnt laufen)
 * und Gruppen je Kreis. Vier Standardgruppen entstehen beim ersten Aufruf der Wand (Gruppe::standard).
 */
class m261215_100000_init extends Migration
{
    public function safeUp()
    {
        $this->safeCreateTable('nexus_idee_gruppe', [
            'id' => $this->primaryKey(),
            'kreis_id' => $this->integer()->notNull(),
            'schluessel' => $this->string(20)->null(),   // neu | besprechen | umsetzen | geparkt -- Name dann uebersetzt
            'name' => $this->string(80)->null(),         // eigener Name der Kreisleitung (hat Vorrang)
            'position' => $this->integer()->notNull()->defaultValue(0),
            'eingeklappt' => $this->boolean()->notNull()->defaultValue(false),
        ]);
        $this->safeAddForeignKey('fk-nexus_idee_gruppe-space', 'nexus_idee_gruppe', 'kreis_id', 'space', 'id', 'CASCADE');
        $this->safeCreateIndex('idx-nexus_idee_gruppe-kreis', 'nexus_idee_gruppe', ['kreis_id', 'position']);

        $this->safeCreateTable('nexus_idee', [
            'id' => $this->primaryKey(),
            'kreis_id' => $this->integer()->notNull(),
            'gruppe_id' => $this->integer()->null(),
            'titel' => $this->string(150)->notNull(),
            'text' => $this->text()->null(),
            'farbe' => $this->string(10)->notNull()->defaultValue('gelb'),
            'zusammengelegt_mit' => $this->integer()->null(),
            'projekt_karte_id' => $this->integer()->null(),
            'created_at' => $this->dateTime()->notNull(),
            'created_by' => $this->integer()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);
        $this->safeAddForeignKey('fk-nexus_idee-space', 'nexus_idee', 'kreis_id', 'space', 'id', 'CASCADE');
        $this->safeAddForeignKey('fk-nexus_idee-gruppe', 'nexus_idee', 'gruppe_id', 'nexus_idee_gruppe', 'id', 'SET NULL');
        $this->safeCreateIndex('idx-nexus_idee-kreis', 'nexus_idee', ['kreis_id', 'gruppe_id']);
    }

    public function safeDown()
    {
        $this->safeDropTable('nexus_idee');
        $this->safeDropTable('nexus_idee_gruppe');
    }
}
