<?php

use humhub\components\Migration;

/**
 * Agora (Liquid Democracy aus der OneApp): alle Tabellen fuer alle Etappen.
 * Feldnamen wie in der OneApp (Uebergabe vom 10.12.2026), damit die spaetere Uebernahme leicht faellt.
 * Alle Zeiten in UTC.
 */
class m261210_200000_init extends Migration
{
    public function safeUp()
    {
        // 4.1 Einstellungen je Gemeinschaft (Kreis)
        $this->safeCreateTable('nexus_agora_settings', [
            'space_id' => $this->integer()->notNull(),
            'proposalWaitDays' => $this->integer()->notNull()->defaultValue(0),
            'requiredVouches' => $this->integer()->notNull()->defaultValue(0),
            'updated_at' => $this->dateTime()->null(),
            'updated_by' => $this->integer()->null(),
            'PRIMARY KEY(space_id)',
        ]);
        $this->safeAddForeignKey('fk-nexus_agora_settings-space', 'nexus_agora_settings', 'space_id', 'space', 'id', 'CASCADE');

        // 4.2 Antrag (Inhaltstyp, damit die normale Kommentarfunktion darunter laeuft)
        $this->safeCreateTable('nexus_agora_proposal', [
            'id' => $this->primaryKey(),
            'uid' => $this->string(32)->notNull(),
            'cellId' => $this->integer()->notNull(),
            'creatorId' => $this->integer()->null(),
            'creatorName' => $this->string(190)->notNull(),
            'title' => $this->string(190)->notNull(),
            'description' => $this->text()->notNull(),
            'category' => $this->string(20)->null(),
            'votingMode' => $this->string(20)->notNull()->defaultValue('YES_NO_ABSTAIN'),
            'status' => $this->string(20)->notNull()->defaultValue('DRAFT'),
            'createdAt' => $this->dateTime()->notNull(),
            'discussionStartedAt' => $this->dateTime()->null(),
            'votingStartedAt' => $this->dateTime()->null(),
            'votingEndsAt' => $this->dateTime()->null(),
            'decidedAt' => $this->dateTime()->null(),
            'archivedAt' => $this->dateTime()->null(),
            'withdrawnAt' => $this->dateTime()->null(),
            'quorumRequired' => $this->decimal(4, 3)->notNull()->defaultValue(0.5),
            'gracePeriodHours' => $this->integer()->notNull()->defaultValue(0),
            'version' => $this->integer()->notNull()->defaultValue(1),
            'eligibleVoters' => $this->text()->null(),       // JSON-Liste; NULL = noch nicht gestartet
            'requiredVouches' => $this->integer()->null(),    // eingefroren beim Start
            'resultSummary' => $this->string(20)->null(),
            'resultReason' => $this->string(40)->null(),
            'resultYes' => $this->integer()->null(),
            'resultNo' => $this->integer()->null(),
            'resultAbstain' => $this->integer()->null(),
            'resultParticipation' => $this->decimal(5, 4)->null(),
            'runoffOfProposalId' => $this->integer()->null(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_proposal-uid', 'nexus_agora_proposal', 'uid', true);
        $this->safeCreateIndex('idx-nexus_agora_proposal-cell', 'nexus_agora_proposal', ['cellId', 'status']);
        $this->safeCreateIndex('idx-nexus_agora_proposal-ends', 'nexus_agora_proposal', ['status', 'votingEndsAt']);
        // je Ursprungsantrag hoechstens EINE Stichwahl
        $this->safeCreateIndex('idx-nexus_agora_proposal-runoff', 'nexus_agora_proposal', 'runoffOfProposalId', true);
        $this->safeAddForeignKey('fk-nexus_agora_proposal-space', 'nexus_agora_proposal', 'cellId', 'space', 'id', 'CASCADE');

        // 4.3 Optionen
        $this->safeCreateTable('nexus_agora_option', [
            'id' => $this->primaryKey(),
            'uid' => $this->string(32)->notNull(),
            'proposalId' => $this->integer()->notNull(),
            'position' => $this->integer()->notNull()->defaultValue(0),
            'label' => $this->string(190)->notNull(),
            'status' => $this->string(20)->notNull()->defaultValue('ACTIVE'),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_option-proposal', 'nexus_agora_option', ['proposalId', 'position']);
        $this->safeAddForeignKey('fk-nexus_agora_option-proposal', 'nexus_agora_option', 'proposalId', 'nexus_agora_proposal', 'id', 'CASCADE');

        // 4.4 Stimmen: eine je Person und Antrag, die letzte zaehlt
        $this->safeCreateTable('nexus_agora_vote', [
            'id' => $this->primaryKey(),
            'proposalId' => $this->integer()->notNull(),
            'voterId' => $this->integer()->notNull(),
            'choice' => $this->string(10)->notNull(),
            'selectedOptionId' => $this->integer()->null(),
            'reasoning' => $this->text()->null(),
            'vouchedBy' => $this->text()->null(),
            'createdAt' => $this->dateTime()->notNull(),
            'updatedAt' => $this->dateTime()->notNull(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_vote-unique', 'nexus_agora_vote', ['proposalId', 'voterId'], true);
        $this->safeAddForeignKey('fk-nexus_agora_vote-proposal', 'nexus_agora_vote', 'proposalId', 'nexus_agora_proposal', 'id', 'CASCADE');

        // 4.5 Stimmuebertragung (Etappe 3)
        $this->safeCreateTable('nexus_agora_delegation', [
            'id' => $this->primaryKey(),
            'proposalId' => $this->integer()->notNull(),
            'cellId' => $this->integer()->notNull(),
            'delegatorId' => $this->integer()->notNull(),
            'delegateId' => $this->integer()->notNull(),
            'status' => $this->string(12)->notNull()->defaultValue('ACTIVE'),
            'createdAt' => $this->dateTime()->notNull(),
            'updatedAt' => $this->dateTime()->notNull(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_delegation-proposal', 'nexus_agora_delegation', ['proposalId', 'status']);
        $this->safeAddForeignKey('fk-nexus_agora_delegation-proposal', 'nexus_agora_delegation', 'proposalId', 'nexus_agora_proposal', 'id', 'CASCADE');

        // 4.6 Buergschaften (Etappe 4) -- gelten fuer die Person, nicht je Kreis
        $this->safeCreateTable('nexus_agora_vouch', [
            'id' => $this->primaryKey(),
            'voucherId' => $this->integer()->notNull(),
            'subjectId' => $this->integer()->notNull(),
            'createdAt' => $this->dateTime()->notNull(),
            'withdrawn' => $this->boolean()->notNull()->defaultValue(0),
            'withdrawnAt' => $this->dateTime()->null(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_vouch-unique', 'nexus_agora_vouch', ['voucherId', 'subjectId'], true);
        $this->safeCreateIndex('idx-nexus_agora_vouch-subject', 'nexus_agora_vouch', ['subjectId', 'withdrawn']);
        $this->safeAddForeignKey('fk-nexus_agora_vouch-voucher', 'nexus_agora_vouch', 'voucherId', 'user', 'id', 'CASCADE');
        $this->safeAddForeignKey('fk-nexus_agora_vouch-subject', 'nexus_agora_vouch', 'subjectId', 'user', 'id', 'CASCADE');

        // 4.7 Historie -- nur anhaengen, nie aendern. Bewusst OHNE Fremdschluessel: bleibt auch nach Loeschen eines Entwurfs
        $this->safeCreateTable('nexus_agora_audit_log', [
            'id' => $this->bigPrimaryKey(),
            'proposalId' => $this->integer()->notNull(),
            'cellId' => $this->integer()->notNull(),
            'eventType' => $this->string(40)->notNull(),
            'actorId' => $this->integer()->null(),
            'actorName' => $this->string(190)->null(),
            'timestamp' => $this->dateTime()->notNull(),
            'payload' => $this->text()->null(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_audit-proposal', 'nexus_agora_audit_log', ['proposalId', 'id']);

        // 4.8 Bearbeitungsverlauf
        $this->safeCreateTable('nexus_agora_edit', [
            'id' => $this->primaryKey(),
            'proposalId' => $this->integer()->notNull(),
            'editorId' => $this->integer()->null(),
            'oldTitle' => $this->string(190)->notNull(),
            'newTitle' => $this->string(190)->notNull(),
            'oldDescription' => $this->text()->notNull(),
            'newDescription' => $this->text()->notNull(),
            'editReason' => $this->text()->null(),
            'versionBefore' => $this->integer()->notNull(),
            'versionAfter' => $this->integer()->notNull(),
            'editedAt' => $this->dateTime()->notNull(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_edit-proposal', 'nexus_agora_edit', ['proposalId', 'id']);
        $this->safeAddForeignKey('fk-nexus_agora_edit-proposal', 'nexus_agora_edit', 'proposalId', 'nexus_agora_proposal', 'id', 'CASCADE');

        // 4.9 Beschlussprotokoll -- genau einmal je Antrag (eindeutiger Schluessel = Sperre gegen Doppelauszaehlung)
        $this->safeCreateTable('nexus_agora_decision_record', [
            'id' => $this->primaryKey(),
            'proposalId' => $this->integer()->notNull(),
            'cellId' => $this->integer()->notNull(),
            'result' => $this->string(20)->notNull(),
            'resultReason' => $this->string(40)->null(),
            'yesVotes' => $this->integer()->notNull(),
            'noVotes' => $this->integer()->notNull(),
            'abstainVotes' => $this->integer()->notNull(),
            'participation' => $this->decimal(5, 4)->notNull(),
            'eligibleVotersCount' => $this->integer()->notNull(),
            'decidedAt' => $this->dateTime()->notNull(),
            'optionResults' => $this->text()->null(),
            'tieOptionIds' => $this->text()->null(),
            'countedVotes' => $this->text()->notNull(),
            'previousHash' => $this->string(64)->null(),
            'hash' => $this->string(64)->notNull(),
        ]);
        $this->safeCreateIndex('idx-nexus_agora_decision-proposal', 'nexus_agora_decision_record', 'proposalId', true);
        $this->safeCreateIndex('idx-nexus_agora_decision-cell', 'nexus_agora_decision_record', ['cellId', 'id']);
    }

    public function safeDown()
    {
        echo "m261210_200000_init does not support migration down.\n";
        return false;
    }
}
