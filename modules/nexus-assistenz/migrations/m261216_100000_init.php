<?php

use yii\db\Migration;

class m261216_100000_init extends Migration
{
    public function safeUp()
    {
        // Je Unterhaltung und Assistenz: dabei (beigetreten) oder privat ("Nur fuer mich", kommt nicht wieder)
        $this->createTable('nexus_assistenz_unterhaltung', [
            'message_id' => $this->integer()->notNull(),
            'assistenz_id' => $this->integer()->notNull(),
            'status' => $this->string(10)->notNull(),
            'geaendert_am' => $this->dateTime()->notNull(),
        ]);
        $this->addPrimaryKey('pk_nexus_assistenz_unterhaltung', 'nexus_assistenz_unterhaltung', ['message_id', 'assistenz_id']);
        $this->addForeignKey('fk_nexus_assistenz_message', 'nexus_assistenz_unterhaltung', 'message_id', 'message', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('nexus_assistenz_unterhaltung');
    }
}
