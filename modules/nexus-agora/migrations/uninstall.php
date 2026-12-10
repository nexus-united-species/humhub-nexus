<?php

use humhub\components\Migration;

class uninstall extends Migration
{
    public function up()
    {
        foreach (['nexus_agora_decision_record', 'nexus_agora_edit', 'nexus_agora_audit_log', 'nexus_agora_vouch', 'nexus_agora_delegation',
                     'nexus_agora_vote', 'nexus_agora_option', 'nexus_agora_proposal', 'nexus_agora_settings'] as $t) {
            $this->safeDropTable($t);
        }
    }

    public function down()
    {
        echo "uninstall does not support migration down.\n";
        return false;
    }
}
