<?php

use humhub\components\Migration;

class uninstall extends Migration
{
    public function up()
    {
        $this->safeDropTable('nexus_idee');
        $this->safeDropTable('nexus_idee_gruppe');
    }

    public function down()
    {
        echo "uninstall does not support migration down.\n";
        return false;
    }
}
