<?php

namespace nexus\modules\gaeste\services;

use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Follow;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use nexus\modules\gaeste\Gast;
use nexus\modules\gaeste\models\GastEintrag;
use nexus\modules\gaeste\Module;
use RuntimeException;
use Throwable;
use Yii;

/**
 * Einladen, Schluessel, Verlaengern, Ausladen, Aufstieg. Ein Gast ist ein eigenes HumHub-Konto ohne Passwort, ohne
 * Authentik-Verbindung und ohne Benutzergruppe; im Namen steht "(Gast)", damit jeder sieht, mit wem er spricht.
 */
class Gaeste
{
    public const MARKE = '(Gast)';
    private const SCHLUESSEL_LAENGE = 24;   // Bytes = 48 Hex-Zeichen, 192 Bit Zufall
    private const SITZUNG_TAGE = 30;

    // ── Rechte ───────────────────────────────────────────────────────────────────

    /** Kreisleitung: Besitzer, Admins und Moderatoren des Kreises, dazu Systemadmins */
    public static function istLeitung(Space $kreis, ?User $u): bool
    {
        if ($u === null || Gast::ist((int)$u->id)) {
            return false;
        }
        if ($u->isSystemAdmin() || $kreis->isAdmin($u->id)) {
            return true;
        }
        return Membership::find()->where(['space_id' => $kreis->id, 'user_id' => $u->id, 'status' => Membership::STATUS_MEMBER,
            'group_id' => Space::USERGROUP_MODERATOR])->exists();
    }

    /** Einladen darf jeder Mitgestalter des Kreises (Josh, 11.12.2026), sobald die Kreisleitung Gaeste eingeschaltet hat */
    public static function darfEinladen(Space $kreis, ?User $u): bool
    {
        return $u !== null && Module::istAn($kreis) && !Gast::ist((int)$u->id) && $kreis->isMember($u->id);
    }

    /** Verlaengern, neuen Link, ausladen: wer eingeladen hat und die Kreisleitung */
    public static function darfVerwalten(GastEintrag $g, ?User $u): bool
    {
        return $u !== null && $g->istGast() && ((int)$g->eingeladen_von === (int)$u->id || self::istLeitung($g->kreis, $u));
    }

    public static function aktiveImKreis(Space $kreis): int
    {
        return (int)GastEintrag::find()->where(['space_id' => $kreis->id, 'aufgestiegen_am' => null, 'widerrufen_am' => null])
            ->andWhere(['>', 'gueltig_bis', date('Y-m-d H:i:s')])->count();
    }

    // ── Einladen ─────────────────────────────────────────────────────────────────

    /**
     * Legt das Gastkonto an und nimmt es in den Kreis auf.
     * @return array{0: GastEintrag, 1: string} Eintrag und der Schluessel (nur jetzt im Klartext bekannt)
     */
    public static function einladen(Space $kreis, User $ich, string $name, string $email = ''): array
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $email = mb_strtolower(trim($email));
        if (!self::darfEinladen($kreis, $ich)) {
            throw new RuntimeException(Texte::t('keine_rechte'));
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60 || preg_match('/[<>"]/', $name)) {
            throw new RuntimeException(Texte::t('fehler_name'));
        }
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                throw new RuntimeException(Texte::t('fehler_email'));
            }
            if (User::find()->where(['email' => $email])->exists()) {
                throw new RuntimeException(Texte::t('fehler_email_vergeben'));
            }
        }
        $modul = Module::instanz();
        if (self::aktiveImKreis($kreis) >= $modul->maxJeKreis) {
            throw new RuntimeException(Texte::t('fehler_zu_viele', ['{n}' => $modul->maxJeKreis]));
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            $user = self::kontoAnlegen($name, $email, $ich);
            $schluessel = self::neuerSchluessel();
            $g = new GastEintrag([
                'user_id' => $user->id,
                'space_id' => $kreis->id,
                'eingeladen_von' => $ich->id,
                'schluessel_hash' => hash('sha256', $schluessel),
                'gueltig_bis' => self::neuesEnde(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if (!$g->save(false)) {
                throw new RuntimeException('Gast nicht gespeichert');
            }
            // Erst NACH dem Eintrag aufnehmen: so weiss jeder Zaun/jede Pruefung schon, dass es ein Gast ist.
            Gast::vergessen();
            $kreis->addMember($user->id, 0, false);
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
        Gast::vergessen();
        return [$g, $schluessel];
    }

    /**
     * Konto ohne Passwort. Zuerst als "deaktiviert" gespeichert: sonst nimmt HumHub es in alle Standard-Kreise und die
     * Standard-Gruppe auf (User::afterSave -> setUpApproved). Danach direkt freigeschaltet (updateAttributes, ohne afterSave).
     */
    private static function kontoAnlegen(string $name, string $email, User $ich): User
    {
        $user = new User();
        $user->username = 'gast-' . bin2hex(random_bytes(5));
        $user->email = $email !== '' ? $email : null;
        $user->status = User::STATUS_DISABLED;
        $user->language = $ich->language ?: '';
        $user->visibility = User::VISIBILITY_REGISTERED_ONLY;
        $user->auth_key = Yii::$app->security->generateRandomString(32);
        $profil = new Profile();
        $user->populateRelation('profile', $profil);
        if (!$user->save(false)) {
            throw new RuntimeException('Konto nicht gespeichert');
        }
        [$vor, $nach] = self::namensTeile($name);
        $profil->user_id = $user->id;
        $profil->firstname = $vor;
        $profil->lastname = trim($nach . ' ' . self::MARKE);
        $profil->save(false);
        $user->updateAttributes(['status' => User::STATUS_ENABLED]);

        // Andere Module reagieren auf jedes neue Konto: nexus-folgen laesst ihm Joshs Profil und dem Marktplatz folgen,
        // Nova begruesst es nach 3 Stunden. Fuer Gaeste beides nicht -- erst beim Aufstieg.
        Follow::deleteAll(['user_id' => $user->id]);
        self::willkommenAussetzen((int)$user->id);
        return $user;
    }

    /** @return array{0: string, 1: string} Vorname, Rest */
    private static function namensTeile(string $name): array
    {
        $teile = explode(' ', $name, 2);
        return [$teile[0], $teile[1] ?? ''];
    }

    private static function willkommenAussetzen(int $userId): void
    {
        try {
            if (Yii::$app->db->getTableSchema('nexus_willkommen', true) !== null) {
                Yii::$app->db->createCommand('INSERT IGNORE INTO nexus_willkommen (user_id, art, sent_at) VALUES (:u, :a, :t)',
                    [':u' => $userId, ':a' => 'gast', ':t' => date('Y-m-d H:i:s')])->execute();
            }
        } catch (Throwable $e) {
            Yii::warning('nexus-gaeste: Begruessung nicht ausgesetzt: ' . $e->getMessage(), 'nexus-gaeste');
        }
    }

    private static function neuerSchluessel(): string
    {
        return bin2hex(random_bytes(self::SCHLUESSEL_LAENGE));
    }

    private static function neuesEnde(): string
    {
        return date('Y-m-d H:i:s', strtotime('+' . Module::instanz()->dauerMonate . ' months'));
    }

    public static function link(string $schluessel): string
    {
        return \yii\helpers\Url::to(['/nexus-gaeste/zugang/index', 't' => $schluessel], true);
    }

    // ── Verwalten ────────────────────────────────────────────────────────────────

    /** Neuer Link -- der alte gilt sofort nicht mehr, offene Sitzungen enden */
    public static function neuerLink(GastEintrag $g): string
    {
        $schluessel = self::neuerSchluessel();
        $g->updateAttributes(['schluessel_hash' => hash('sha256', $schluessel)]);
        self::sitzungenBeenden($g->user);
        return $schluessel;
    }

    /** Verlaengern um die volle Dauer ab heute; holt auch abgelaufene und ausgeladene Gaeste zurueck */
    public static function verlaengern(GastEintrag $g): void
    {
        $g->updateAttributes(['gueltig_bis' => self::neuesEnde(), 'widerrufen_am' => null, 'widerrufen_von' => null]);
        if ((int)$g->user->status !== User::STATUS_ENABLED) {
            $g->user->updateAttributes(['status' => User::STATUS_ENABLED]);
        }
    }

    /** Ausladen: Konto stillgelegt, alle Sitzungen beendet. Beitraege bleiben stehen. */
    public static function ausladen(GastEintrag $g, User $ich): void
    {
        // Auch der Schluessel wird ungueltig: "Wieder einladen" gibt einen neuen Link aus, der alte bleibt tot
        $g->updateAttributes(['widerrufen_am' => date('Y-m-d H:i:s'), 'widerrufen_von' => $ich->id,
            'schluessel_hash' => hash('sha256', self::neuerSchluessel())]);
        self::stilllegen($g);
    }

    private static function stilllegen(GastEintrag $g): void
    {
        $u = $g->user;
        if ($u !== null) {
            $u->updateAttributes(['status' => User::STATUS_DISABLED]);
            self::sitzungenBeenden($u);
        }
    }

    /** Neuer auth_key macht jedes "angemeldet bleiben"-Cookie ungueltig; offene Sitzungen werden geloescht */
    private static function sitzungenBeenden(?User $u): void
    {
        if ($u === null) {
            return;
        }
        $u->updateAttributes(['auth_key' => Yii::$app->security->generateRandomString(32)]);
        try {
            Yii::$app->db->createCommand()->delete('user_http_session', ['user_id' => $u->id])->execute();
        } catch (Throwable $e) {
            Yii::warning('nexus-gaeste: Sitzungen nicht geloescht: ' . $e->getMessage(), 'nexus-gaeste');
        }
    }

    /** Taeglich: abgelaufene Gaeste stilllegen (nicht loeschen -- verlaengern holt sie zurueck) */
    public static function abgelaufeneStilllegen(): int
    {
        $n = 0;
        $liste = GastEintrag::find()->where(['aufgestiegen_am' => null, 'widerrufen_am' => null])
            ->andWhere(['<=', 'gueltig_bis', date('Y-m-d H:i:s')])->all();
        foreach ($liste as $g) {
            if ($g->user !== null && (int)$g->user->status === User::STATUS_ENABLED) {
                self::stilllegen($g);
                $n++;
            }
        }
        return $n;
    }

    // ── Zugang ───────────────────────────────────────────────────────────────────

    public static function perSchluessel(string $t): ?GastEintrag
    {
        if (!preg_match('/^[a-f0-9]{' . (self::SCHLUESSEL_LAENGE * 2) . '}$/', $t)) {
            return null;
        }
        return GastEintrag::findOne(['schluessel_hash' => hash('sha256', $t)]);
    }

    public static function eintragVon(int $userId): ?GastEintrag
    {
        return GastEintrag::findOne(['user_id' => $userId]);
    }

    public static function anmelden(GastEintrag $g): bool
    {
        $u = $g->user;
        if ($u === null || !$g->istGueltig() || (int)$u->status !== User::STATUS_ENABLED) {
            return false;
        }
        $ok = Yii::$app->user->login($u, self::SITZUNG_TAGE * 86400);
        if ($ok) {
            $g->updateAttributes(['letzter_besuch' => date('Y-m-d H:i:s')]);
        }
        return $ok;
    }

    public static function chartaBestaetigen(GastEintrag $g): void
    {
        $g->updateAttributes(['charta_am' => date('Y-m-d H:i:s')]);
    }

    // ── Aufstieg ─────────────────────────────────────────────────────────────────

    /**
     * Vorbereitung: der Gast traegt seine E-Mail ein (wenn noch keine da ist). Registriert er sich danach mit genau dieser
     * Adresse, verknuepft HumHub die erste Authentik-Anmeldung von selbst mit dem Gastkonto (AuthClientService::
     * autoMapToExistingUser) -- auch auf einem anderen Geraet. Dann greift aufsteigen().
     */
    public static function emailSetzen(GastEintrag $g, string $email): void
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            throw new RuntimeException(Texte::t('fehler_email'));
        }
        if (User::find()->where(['email' => $email])->andWhere(['!=', 'id', $g->user_id])->exists()) {
            throw new RuntimeException(Texte::t('fehler_email_vergeben'));
        }
        $g->user->updateAttributes(['email' => $email]);
    }

    /**
     * Aus dem Gast wird ein Mitgestalter: Marke "(Gast)" weg, Standard-Gruppe und Standard-Kreise wie bei jedem neuen
     * Konto, nexus-folgen, und Nova begruesst ihn. Beitraege, Kommentare und Kreis bleiben -- es ist dasselbe Konto.
     */
    public static function aufsteigen(GastEintrag $g): void
    {
        $u = $g->user;
        if ($u === null || !$g->istGast()) {
            return;
        }
        $g->updateAttributes(['aufgestiegen_am' => date('Y-m-d H:i:s')]);
        Gast::vergessen();

        $profil = $u->profile;
        if ($profil !== null) {
            $profil->lastname = trim(str_replace(self::MARKE, '', (string)$profil->lastname));
            $profil->save(false);
        }
        if ((int)$u->status !== User::STATUS_ENABLED) {
            $u->updateAttributes(['status' => User::STATUS_ENABLED]);
        }
        $userModul = Yii::$app->getModule('user');
        if ($u->allowAssignDefaultGroup() && ($gruppe = $userModul->getDefaultGroup())) {
            $gruppe->addUser($u);
        }
        foreach (Space::findAll(['auto_add_new_members' => 1]) as $kreis) {
            $kreis->addMember($u->id);
        }
        // Den eigenen Kreis darf er jetzt verlassen wie jeder andere
        Membership::updateAll(['can_cancel_membership' => 1], ['space_id' => $g->space_id, 'user_id' => $u->id]);
        $folgen = Yii::$app->getModule('nexus-folgen');
        if ($folgen !== null && method_exists($folgen, 'folgenLassen')) {
            try {
                $folgen->folgenLassen($u);
            } catch (Throwable $e) {
                Yii::warning('nexus-gaeste: folgen: ' . $e->getMessage(), 'nexus-gaeste');
            }
        }
        try {
            Yii::$app->db->createCommand()->delete('nexus_willkommen', ['user_id' => $u->id, 'art' => 'gast'])->execute();
        } catch (Throwable $e) {
            // Tabelle fehlt: Nova ist nicht installiert
        }
    }
}
