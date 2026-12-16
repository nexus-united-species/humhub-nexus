<?php

use yii\db\Migration;

class uninstall extends Migration
{
    public function up()
    {
        $this->dropTable('nexus_assistenz_unterhaltung');
    }

    public function down()
    {
        return false;
    }
}
