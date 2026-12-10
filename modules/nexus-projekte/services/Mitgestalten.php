<?php

namespace nexus\modules\projekte\services;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use nexus\modules\projekte\models\Team;
use nexus\modules\projekte\models\TeamAufgabe;
use nexus\modules\projekte\models\TeamMitglied;
use nexus\modules\projekte\Module;
use Throwable;
use Yii;

/**
 * "Mitgestalten – Hier brauchen wir dich" (10.12.2026, aus dem Meeting: die Teams waren zu versteckt, die Aufgaben
 * zu abstrakt, und Anfragen blieben bei einer einzigen Person liegen).
 *
 * - Offene Aufgaben aller Teams, die man sehen darf, mit Zeit, Faehigkeit, Archetyp und Ansprechpartner
 * - Teams ohne Koordination ("Hier kannst du Verantwortung uebernehmen")
 * - Erinnerung: Anfrage nach 3 Tagen ohne Antwort -> Leitung erinnert, der Mensch hoert "wir melden uns";
 *   nach 7 Tagen -> das Community-Team (sonst die Systemadmins) bekommt Bescheid. Jede Stufe genau einmal.
 */
class Mitgestalten
{
    public const ERINNERN_NACH_TAGEN = 3;
    public const WEITERGEBEN_NACH_TAGEN = 7;
    /** Gruppe, die nach einer Woche einspringt; fehlt sie, die Systemadmins */
    public const TEAM_GRUPPE = 'Community-Team';

    /** @var array<int, Team[]> je Mensch einmal je Anfrage */
    private static array $merker = [];

    /** @return Team[] Teams, die Mitwirkende suchen oder arbeiten, aus Kreisen, die der Mensch sehen darf */
    public static function sichtbareTeams(User $ich): array
    {
        if (isset(self::$merker[$ich->id])) {
            return self::$merker[$ich->id];
        }
        $liste = [];
        foreach (Team::find()->where(['status' => ['suchend', 'aktiv']])->with(['kreis', 'aufgaben', 'koordination', 'ausschreiber'])
                     ->orderBy([new \yii\db\Expression("FIELD(status, 'suchend', 'aktiv')"), 'titel' => SORT_ASC])->all() as $team) {
            $kreis = $team->kreis;
            if ($kreis === null || !Module::istAn($kreis)) {
                continue;
            }
            if ((int)$kreis->visibility === Space::VISIBILITY_NONE && !$kreis->isMember($ich->id) && !$ich->isSystemAdmin()) {
                continue;
            }
            $liste[] = $team;
        }
        return self::$merker[$ich->id] = $liste;
    }

    /**
     * Offene Aufgaben (noch niemand zustaendig, nicht erledigt).
     * @return array<int, array{aufgabe: TeamAufgabe, team: Team, meine: TeamMitglied|null}>
     */
    public static function offeneAufgaben(User $ich): array
    {
        $teams = self::sichtbareTeams($ich);
        $meine = [];
        if ($teams !== []) {
            foreach (TeamMitglied::find()->where(['user_id' => $ich->id, 'team_id' => array_map(static fn($t) => $t->id, $teams)])->all() as $m) {
                $meine[(int)$m->team_id] = $m;
            }
        }
        $liste = [];
        foreach ($teams as $team) {
            foreach ($team->aufgaben as $a) {
                if ($a->istOffen()) {
                    $liste[] = ['aufgabe' => $a, 'team' => $team, 'meine' => $meine[(int)$team->id] ?? null];
                }
            }
        }
        return $liste;
    }

    /** @return Team[] Teams, die noch keine Koordination haben */
    public static function ohneKoordination(User $ich): array
    {
        return array_values(array_filter(self::sichtbareTeams($ich), static fn(Team $t) => $t->koordination_id === null));
    }

    /** Wer Fragen beantwortet: die Koordination, sonst wer das Team ausgeschrieben hat */
    public static function ansprechpartner(Team $team): ?User
    {
        return $team->koordination ?? $team->ausschreiber;
    }

    /** Startseite: ein paar offene Aufgaben, die der Mensch noch nicht angefragt hat -- jeden Tag andere vorn */
    public static function auswahlFuerStartseite(User $ich, int $anzahl): array
    {
        $liste = array_values(array_filter(self::offeneAufgaben($ich), static fn($e) => $e['meine'] === null
            || in_array($e['meine']->status, ['abgesagt', 'beendet'], true)));
        $tag = date('Y-m-d');
        usort($liste, static fn($x, $y) => crc32($tag . $x['aufgabe']->id) <=> crc32($tag . $y['aufgabe']->id));
        return array_slice($liste, 0, $anzahl);
    }

    // ── Erinnern (taeglich) ─────────────────────────────────────────────────

    public static function anfragenErinnern(): void
    {
        $jetzt = date('Y-m-d H:i:s');
        $grenze1 = date('Y-m-d H:i:s', strtotime('-' . self::ERINNERN_NACH_TAGEN . ' days'));
        $grenze2 = date('Y-m-d H:i:s', strtotime('-' . self::WEITERGEBEN_NACH_TAGEN . ' days'));

        foreach (TeamMitglied::find()->where(['status' => 'angefragt', 'erinnert_am' => null])->andWhere(['<', 'created_at', $grenze1])->all() as $m) {
            $m->updateAttributes(['erinnert_am' => $jetzt]);
            try {
                self::ersteErinnerung($m);
            } catch (Throwable $e) {
                Yii::error('nexus-projekte: Anfrage-Erinnerung ' . $m->id . ': ' . $e->getMessage(), 'nexus-projekte');
            }
        }
        foreach (TeamMitglied::find()->where(['status' => 'angefragt', 'eskaliert_am' => null])->andWhere(['<', 'created_at', $grenze2])->all() as $m) {
            $m->updateAttributes(['eskaliert_am' => $jetzt]);
            try {
                self::weitergeben($m);
            } catch (Throwable $e) {
                Yii::error('nexus-projekte: Anfrage-Weitergabe ' . $m->id . ': ' . $e->getMessage(), 'nexus-projekte');
            }
        }
    }

    private static function ersteErinnerung(TeamMitglied $m): void
    {
        $team = Team::findOne($m->team_id);
        $mensch = User::findOne($m->user_id);
        if ($team === null || $mensch === null || !Module::istAn($team->kreis)) {
            return;
        }
        $text = sprintf("%s Erinnerung: **%s** hat am %s angeboten, im Team **%s** mitzuhelfen, und wartet noch auf eine Antwort.\n\n"
            . "Bitte schreib kurz zurück – ein Gespräch reicht, danach auf der Teamseite „Aufnehmen“ oder freundlich absagen. "
            . "Nach %d Tagen geben wir die Anfrage an das Community-Team weiter.",
            Teams::SYMBOL, $mensch->displayName, Texte::datum($m->created_at), $team->titel, self::WEITERGEBEN_NACH_TAGEN);
        foreach (Teams::leitung($team) as $l) {
            if ((int)$l->id !== (int)$mensch->id) {
                Teams::nachricht($l, $team, $text, $mensch);
            }
        }
        Teams::nachricht($mensch, $team, sprintf("%s Danke, dass du im Team **%s** mithelfen möchtest! 🙏\n\n"
            . "Dein Angebot ist angekommen. Die Menschen, die das Team leiten, melden sich bald bei dir – wir haben sie gerade daran erinnert.",
            Teams::SYMBOL, $team->titel));
    }

    private static function weitergeben(TeamMitglied $m): void
    {
        $team = Team::findOne($m->team_id);
        $mensch = User::findOne($m->user_id);
        if ($team === null || $mensch === null || !Module::istAn($team->kreis)) {
            return;
        }
        $leitung = array_map(static fn($u) => (int)$u->id, Teams::leitung($team));
        $text = sprintf("%s Seit einer Woche wartet **%s** auf eine Antwort im Team **%s** (angefragt am %s). Die Leitung wurde schon erinnert.\n\n"
            . "Kannst du dich kurz melden oder die Leitung anstupsen? So geht niemand verloren, der mithelfen möchte.",
            Teams::SYMBOL, $mensch->displayName, $team->titel, Texte::datum($m->created_at));
        foreach (self::einspringer() as $u) {
            if ((int)$u->id !== (int)$mensch->id && !in_array((int)$u->id, $leitung, true)) {
                Teams::nachricht($u, $team, $text, $mensch);
            }
        }
    }

    /** @return User[] das Community-Team, sonst die Systemadmins */
    private static function einspringer(): array
    {
        $gruppe = Group::findOne(['name' => self::TEAM_GRUPPE]);
        $leute = $gruppe === null ? [] : User::find()->innerJoin('group_user gu', 'gu.user_id = user.id')
            ->where(['gu.group_id' => $gruppe->id, 'user.status' => User::STATUS_ENABLED])->all();
        if ($leute === []) {
            $admin = Group::getAdminGroup();
            $leute = $admin === null ? [] : User::find()->innerJoin('group_user gu', 'gu.user_id = user.id')
                ->where(['gu.group_id' => $admin->id, 'user.status' => User::STATUS_ENABLED])->all();
        }
        return $leute;
    }
}
