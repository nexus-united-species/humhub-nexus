<?php

namespace nexus\modules\agora\services;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;

/**
 * Export der Agora eines Kreises fuer die spaetere Uebernahme in die N.E.X.U.S. OneApp (Uebergabe Abschnitt 15):
 * Einstellungen, Antraege, Optionen, Stimmen, Uebertragungen, Buergschaften, Historie, Bearbeitungen, Beschlussprotokolle.
 * Werte und Zeiten (UTC) genau wie gespeichert -- Statuswerte usw. sind schon die englischen Werte der OneApp.
 *
 * Bewusst NICHT dabei: Entwuerfe (nur fuer ihre Verfasser sichtbar), E-Mail-Adressen. Menschen erscheinen nur mit
 * Portal-Kennung (guid), Benutzername und Anzeigename unter "personen" -- das Zuordnen zu OneApp-Identitaeten (DIDs)
 * ist ein eigener spaeterer Schritt.
 */
class Export
{
    public const FORMAT = 'nexus-agora-export/1';

    public static function daten(Space $kreis): array
    {
        $db = Yii::$app->db;
        $holen = fn(string $sql, array $p = []) => $db->createCommand($sql, $p)->queryAll();
        $k = (int)$kreis->id;

        $antraege = $holen("SELECT * FROM nexus_agora_proposal WHERE cellId = :k AND status <> 'DRAFT' ORDER BY id", [':k' => $k]);
        $ids = array_map(fn($a) => (int)$a['id'], $antraege);
        $in = $ids === [] ? '0' : implode(',', $ids);

        $optionen = $holen("SELECT * FROM nexus_agora_option WHERE proposalId IN ($in) ORDER BY proposalId, position, id");
        $stimmen = $holen("SELECT * FROM nexus_agora_vote WHERE proposalId IN ($in) ORDER BY proposalId, id");
        $uebertragungen = $holen("SELECT * FROM nexus_agora_delegation WHERE proposalId IN ($in) ORDER BY proposalId, id");
        $historie = $holen("SELECT * FROM nexus_agora_audit_log WHERE proposalId IN ($in) ORDER BY id");
        $bearbeitungen = $holen("SELECT * FROM nexus_agora_edit WHERE proposalId IN ($in) ORDER BY id");
        $beschluesse = $holen('SELECT * FROM nexus_agora_decision_record WHERE cellId = :k ORDER BY id', [':k' => $k]);
        $einstellungen = $db->createCommand('SELECT proposalWaitDays, requiredVouches, updated_at FROM nexus_agora_settings WHERE space_id = :k', [':k' => $k])->queryOne() ?: null;

        // Buergschaften: alle, bei denen die bestaetigte Person heute Mitgestalter des Kreises ist (gezaehlt werden ohnehin nur
        // Buergen aus dem Kreis -- die Liste bleibt vollstaendig, die OneApp entscheidet selbst)
        $mitgestalter = array_map(fn(User $u) => (int)$u->id, Regeln::mitgestalter($kreis));
        $inM = $mitgestalter === [] ? '0' : implode(',', $mitgestalter);
        $buergschaften = $holen("SELECT * FROM nexus_agora_vouch WHERE subjectId IN ($inM) ORDER BY id");

        // Alle vorkommenden Menschen
        $personen = $mitgestalter;
        foreach ($antraege as $a) { $personen[] = (int)$a['creatorId']; foreach ((array)json_decode((string)$a['eligibleVoters'], true) as $v) { $personen[] = (int)$v; } }
        foreach ($stimmen as $s) { $personen[] = (int)$s['voterId']; }
        foreach ($uebertragungen as $u) { $personen[] = (int)$u['delegatorId']; $personen[] = (int)$u['delegateId']; }
        foreach ($buergschaften as $b) { $personen[] = (int)$b['voucherId']; }
        foreach ($historie as $h) { $personen[] = (int)$h['actorId']; }
        $personen = array_values(array_filter(array_unique($personen)));
        $liste = [];
        foreach (User::find()->where(['id' => $personen])->all() as $u) {
            $liste[] = ['id' => (int)$u->id, 'guid' => $u->guid, 'username' => $u->username, 'displayName' => $u->displayName,
                'mitgestalter' => in_array((int)$u->id, $mitgestalter, true)];
        }

        return [
            'format' => self::FORMAT,
            'exportedAt' => gmdate('Y-m-d\TH:i:s\Z'),
            'zeitzone' => 'UTC',
            'kreis' => ['id' => $k, 'guid' => $kreis->guid, 'name' => $kreis->name, 'url' => $kreis->url, 'gruenderId' => (int)$kreis->created_by],
            'einstellungen' => $einstellungen,
            'personen' => $liste,
            'antraege' => $antraege,
            'optionen' => $optionen,
            'stimmen' => $stimmen,
            'uebertragungen' => $uebertragungen,
            'buergschaften' => $buergschaften,
            'historie' => $historie,
            'bearbeitungen' => $bearbeitungen,
            'beschluesse' => $beschluesse,
        ];
    }
}
