<?php

namespace nexus\modules\marktplatz\services;

use humhub\modules\content\models\Content;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use nexus\modules\marktplatz\models\Anzeige;
use nexus\modules\marktplatz\models\AnzeigeWaehrung;
use nexus\modules\marktplatz\models\Bild;
use nexus\modules\marktplatz\models\Kategorie;
use nexus\modules\marktplatz\models\Meldung;
use nexus\modules\marktplatz\models\Merk;
use nexus\modules\marktplatz\models\Waehrung;
use nexus\modules\marktplatz\Module;
use Throwable;
use Yii;
use yii\web\UploadedFile;

/**
 * Was mit Anzeigen passiert: aufgeben, aendern, Stand, verlaengern, loeschen, merken, melden, ausblenden.
 * Benachrichtigungen laufen ueber die privaten Nachrichten des Assistenten (nexus-arbeitszeit), wenn vorhanden.
 */
class Markt
{
    public const TITEL_NACHRICHT = '🛒 Marktplatz';

    /**
     * Neue Anzeige ($a = null) oder Aenderung.
     *
     * @param array $daten  Formularfelder (art, kategorie_id, titel, beschreibung, ort, lat, lng, online, laufzeit,
     *                      gewerblich, anbieter_*, oeffentlich, ortskreis_id, annahme[<id>], preis[<id>], bild_weg[])
     * @param UploadedFile[] $neueBilder
     */
    public static function speichern(?Anzeige $a, User $ich, array $daten, array $neueBilder): Anzeige
    {
        $kreis = Module::instanz()?->marktKreis();
        if ($kreis === null) {
            throw new Fehler(Texte::t('nicht_eingestellt'));
        }
        $neu = $a === null;
        if ($neu) {
            $a = new Anzeige($kreis, Content::VISIBILITY_PUBLIC);
            $a->user_id = $ich->id;
            $a->content->created_by = $ich->id;   // nicht vom angemeldeten Menschen abhaengen (Konsole, Uebernahme)
            $a->stand = Anzeige::VERFUEGBAR;
            $a->erstellt_am = gmdate('Y-m-d H:i:s');
        } elseif (!Rechte::darfBearbeiten($a, $ich)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $a->art = (string)($daten['art'] ?? '');
        $a->kategorie_id = (int)($daten['kategorie_id'] ?? 0);
        $a->titel = (string)($daten['titel'] ?? '');
        $a->beschreibung = (string)($daten['beschreibung'] ?? '');
        $a->online = !empty($daten['online']) ? 1 : 0;
        $a->gewerblich = !empty($daten['gewerblich']) ? 1 : 0;
        $a->anbieter_name = $a->gewerblich ? (string)($daten['anbieter_name'] ?? '') : '';
        $a->anbieter_anschrift = $a->gewerblich ? (string)($daten['anbieter_anschrift'] ?? '') : '';
        $a->anbieter_email = $a->gewerblich ? (string)($daten['anbieter_email'] ?? '') : '';
        $a->oeffentlich = !empty($daten['oeffentlich']) ? 1 : 0;
        self::ortUebernehmen($a, $daten);
        if ($neu || isset($daten['laufzeit'])) {
            $a->bis = self::bisDatum((int)($daten['laufzeit'] ?? Module::LAUFZEIT_TAGE));
        }
        $ortskreis = (int)($daten['ortskreis_id'] ?? 0);
        $a->ortskreis_id = $ortskreis > 0 && isset(self::ortsKreise($ich)[$ortskreis]) ? $ortskreis : null;
        $a->geaendert_am = gmdate('Y-m-d H:i:s');

        $annahmen = self::annahmenAus($daten);
        if ($annahmen === []) {
            $a->addError('annahme', Texte::t('annahme_pflicht'));
        }
        $kategorie = Kategorie::alle()[$a->kategorie_id] ?? null;
        if ($kategorie !== null && !$kategorie->aktiv && ($neu || (int)$a->getOldAttribute('kategorie_id') !== $a->kategorie_id)) {
            $a->addError('kategorie_id', Texte::t('kategorie_aus'));
        }
        $weg = array_map('intval', (array)($daten['bild_weg'] ?? []));
        $bleiben = $neu ? 0 : count(array_filter($a->bilder, fn(Bild $b) => !in_array((int)$b->id, $weg, true)));
        $neueBilder = array_values(array_filter($neueBilder, fn($d) => $d instanceof UploadedFile && $d->error !== UPLOAD_ERR_NO_FILE));
        if ($bleiben + count($neueBilder) > Module::MAX_BILDER) {
            $a->addError('bilder', sprintf(Texte::t('zu_viele_bilder'), Module::MAX_BILDER));
        }
        $fehler = $a->getErrors();
        if (!$a->validate() || $fehler !== []) {
            foreach ($fehler as $feld => $liste) {
                foreach ($liste as $f) {
                    $a->addError($feld, $f);
                }
            }
            throw new Fehler(implode(' ', array_unique($a->getErrorSummary(true))));
        }

        $dateien = [];
        foreach ($neueBilder as $datei) {
            $name = $datei->error === UPLOAD_ERR_OK ? Bilder::speichern((string)@file_get_contents($datei->tempName)) : null;
            if ($name === null) {
                throw new Fehler(sprintf(Texte::t('bild_ungueltig'), $datei->name));
            }
            $dateien[] = $name;
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            if (!$a->save(false)) {
                throw new Fehler(implode(' ', $a->getErrorSummary(false)));
            }
            // HumHub stellt neue Inhalte von Nicht-Mitgliedern still auf "privat" (fehlt CreatePublicContent im Kreis).
            // Der Marktplatz-Kreis ist nur Ablage, niemand ist dort Mitglied -- Anzeigen sind fuer alle Angemeldeten da.
            if ((int)$a->content->visibility !== Content::VISIBILITY_PUBLIC) {
                $a->content->updateAttributes(['visibility' => Content::VISIBILITY_PUBLIC]);
            }
            AnzeigeWaehrung::deleteAll(['anzeige_id' => $a->id]);
            foreach ($annahmen as $wid => $preis) {
                (new AnzeigeWaehrung(['anzeige_id' => $a->id, 'waehrung_id' => $wid, 'preis' => $preis]))->save(false);
            }
            $entfernt = [];
            foreach (Bild::find()->where(['anzeige_id' => $a->id, 'id' => $weg])->all() as $b) {
                $entfernt[] = $b->datei;
                $b->delete();
            }
            $pos = (int)Bild::find()->where(['anzeige_id' => $a->id])->max('position');
            foreach ($dateien as $name) {
                (new Bild(['anzeige_id' => $a->id, 'datei' => $name, 'position' => ++$pos]))->save(false);
            }
            $tx->commit();
        } catch (Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
        foreach ($entfernt as $name) {
            Bilder::aufraeumen($name);
        }
        $a->refresh();
        return $a;
    }

    /** @return array<int, string> Waehrungs-ID => Preis (leer = ohne Preis) */
    private static function annahmenAus(array $daten): array
    {
        $aktive = Waehrung::aktive();
        $liste = [];
        foreach ((array)($daten['annahme'] ?? []) as $id => $an) {
            $id = (int)$id;
            if (!$an || !isset($aktive[$id])) {
                continue;
            }
            $preis = $aktive[$id]->mitPreis() ? trim(mb_substr((string)($daten['preis'][$id] ?? ''), 0, 60)) : '';
            $liste[$id] = $preis;
        }
        return $liste;
    }

    private static function ortUebernehmen(Anzeige $a, array $daten): void
    {
        $a->ort = trim(mb_substr((string)($daten['ort'] ?? ''), 0, 120));
        $lat = $daten['lat'] ?? '';
        $lng = $daten['lng'] ?? '';
        // Nur Ort, nie Adresse: auf zwei Stellen gerundet (etwa 1 km)
        $a->lat = is_numeric($lat) && is_numeric($lng) && $a->ort !== '' ? (string)round((float)$lat, 2) : null;
        $a->lng = $a->lat !== null ? (string)round((float)$lng, 2) : null;
    }

    public static function bisDatum(int $tage): string
    {
        $tage = max(1, min(Module::MAX_LAUFZEIT_TAGE, $tage));
        return gmdate('Y-m-d', time() + $tage * 86400);
    }

    /** @return array<int, Space> Orts-Kreise, in denen der Mensch Mitgestalter ist (fuer "auch dort zeigen") */
    public static function ortsKreise(User $ich): array
    {
        [$von, $bis] = Module::instanz()->ortsKreisSortierung + [200, 299];
        return Space::find()->alias('s')
            ->innerJoin(Membership::tableName() . ' m', 'm.space_id = s.id AND m.user_id = :u AND m.status = :st', [':u' => $ich->id, ':st' => Membership::STATUS_MEMBER])
            ->where(['between', 's.sort_order', (int)$von, (int)$bis])
            ->andWhere(['s.status' => Space::STATUS_ENABLED])
            ->orderBy(['s.name' => SORT_ASC])->indexBy('id')->all();
    }

    public static function standSetzen(Anzeige $a, User $ich, string $stand): void
    {
        if (!Rechte::darfBearbeiten($a, $ich) || !in_array($stand, Anzeige::STAENDE, true)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $a->stand = $stand;
        $a->geaendert_am = gmdate('Y-m-d H:i:s');
        $a->save(false, ['stand', 'geaendert_am']);
    }

    public static function verlaengern(Anzeige $a, User $ich): void
    {
        if (!Rechte::darfBearbeiten($a, $ich)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $a->bis = self::bisDatum(Module::LAUFZEIT_TAGE);
        $a->erinnert_am = null;
        if ($a->stand === Anzeige::ERLEDIGT) {
            $a->stand = Anzeige::VERFUEGBAR;
        }
        $a->geaendert_am = gmdate('Y-m-d H:i:s');
        $a->save(false, ['bis', 'erinnert_am', 'stand', 'geaendert_am']);
    }

    public static function loeschen(Anzeige $a, User $ich): void
    {
        if (!Rechte::darfLoeschen($a, $ich)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $dateien = array_map(fn(Bild $b) => $b->datei, $a->bilder);
        $fremd = !Rechte::istEigene($a, $ich);
        [$besitzer, $titel] = [(int)$a->user_id, $a->titel];
        $a->hardDelete();
        foreach ($dateien as $name) {
            Bilder::aufraeumen($name);
        }
        if ($fremd) {
            self::benachrichtigen($besitzer, 'n_geloescht', ['{titel}' => $titel]);
        }
    }

    public static function merkenUmschalten(Anzeige $a, User $ich): bool
    {
        $merk = Merk::findOne(['user_id' => $ich->id, 'anzeige_id' => $a->id]);
        if ($merk !== null) {
            $merk->delete();
            return false;
        }
        (new Merk(['user_id' => $ich->id, 'anzeige_id' => $a->id, 'erstellt_am' => gmdate('Y-m-d H:i:s')]))->save(false);
        return true;
    }

    public static function gemerkt(int $userId): array
    {
        return array_map('intval', Merk::find()->select('anzeige_id')->where(['user_id' => $userId])->column());
    }

    public static function melden(Anzeige $a, User $ich, string $grund): void
    {
        $grund = trim(mb_substr($grund, 0, 500));
        if (mb_strlen($grund) < 5) {
            throw new Fehler(Texte::t('melden_grund_pflicht'));
        }
        if (Meldung::find()->where(['anzeige_id' => $a->id, 'user_id' => $ich->id, 'erledigt_am' => null])->exists()) {
            return;
        }
        (new Meldung(['anzeige_id' => $a->id, 'user_id' => $ich->id, 'grund' => $grund, 'erstellt_am' => gmdate('Y-m-d H:i:s')]))->save(false);
        foreach (self::moderatorIds() as $id) {
            if ($id !== (int)$ich->id) {
                self::benachrichtigen($id, 'n_gemeldet', ['{titel}' => $a->titel], [['link' => self::absolut(['/nexus-marktplatz/verwaltung/index']), 'art' => 'oeffnen']]);
            }
        }
    }

    public static function ausblenden(Anzeige $a, User $ich, string $grund): void
    {
        if (!Rechte::istModerator($ich)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $grund = trim(mb_substr($grund, 0, 500));
        if (mb_strlen($grund) < 5) {
            throw new Fehler(Texte::t('ausblenden_grund_pflicht'));
        }
        $a->ausgeblendet = 1;
        $a->ausgeblendet_grund = $grund;
        $a->ausgeblendet_von = $ich->id;
        $a->save(false, ['ausgeblendet', 'ausgeblendet_grund', 'ausgeblendet_von']);
        Meldung::updateAll(['erledigt_von' => $ich->id, 'erledigt_am' => gmdate('Y-m-d H:i:s')], ['anzeige_id' => $a->id, 'erledigt_am' => null]);
        self::benachrichtigen((int)$a->user_id, 'n_ausgeblendet', ['{titel}' => $a->titel, '{grund}' => $grund],
            [['link' => self::absolut(['/nexus-marktplatz/markt/anzeige', 'id' => $a->id]), 'art' => 'oeffnen'], ['person' => (int)$ich->id]]);
    }

    public static function einblenden(Anzeige $a, User $ich): void
    {
        if (!Rechte::istModerator($ich)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $a->ausgeblendet = 0;
        $a->ausgeblendet_grund = null;
        $a->ausgeblendet_von = null;
        $a->save(false, ['ausgeblendet', 'ausgeblendet_grund', 'ausgeblendet_von']);
    }

    public static function meldungErledigt(Meldung $m, User $ich): void
    {
        if (!Rechte::istModerator($ich)) {
            throw new Fehler(Texte::t('keine_rechte'));
        }
        $m->erledigt_von = $ich->id;
        $m->erledigt_am = gmdate('Y-m-d H:i:s');
        $m->save(false, ['erledigt_von', 'erledigt_am']);
    }

    /** Taeglich: Erinnerung, wenn eine Anzeige in wenigen Tagen ablaeuft -- je Laufzeit genau einmal */
    public static function erinnern(): int
    {
        $grenze = gmdate('Y-m-d', time() + Module::ERINNERN_TAGE * 86400);
        $n = 0;
        $liste = Anzeige::find()->where(['ausgeblendet' => 0, 'erinnert_am' => null])
            ->andWhere(['!=', 'stand', Anzeige::ERLEDIGT])
            ->andWhere(['between', 'bis', gmdate('Y-m-d'), $grenze])->all();
        foreach ($liste as $a) {
            $a->erinnert_am = gmdate('Y-m-d H:i:s');
            $a->save(false, ['erinnert_am']);
            self::benachrichtigen((int)$a->user_id, 'n_laeuft_ab', ['{titel}' => $a->titel, '{datum}' => Texte::datum($a->bis)],
                [['link' => self::absolut(['/nexus-marktplatz/markt/meine']), 'art' => 'oeffnen']]);
            $n++;
        }
        return $n;
    }

    /** @return int[] Systemadmins und alle, die "Alle Inhalte verwalten" duerfen (Community-Team) */
    public static function moderatorIds(): array
    {
        $db = Yii::$app->db;
        $gruppen = $db->createCommand("SELECT group_id FROM group_permission WHERE permission_id = 'admin_manage_all_content' AND state = 1")->queryColumn();
        $admins = $db->createCommand('SELECT id FROM `group` WHERE is_admin_group = 1')->queryColumn();
        $ids = $db->createCommand('SELECT DISTINCT gu.user_id FROM group_user gu JOIN user u ON u.id = gu.user_id AND u.status = 1 WHERE gu.group_id IN (' .
            implode(',', array_map('intval', array_merge($gruppen, $admins, [0]))) . ')')->queryColumn();
        return array_map('intval', $ids);
    }

    private static function absolut(array $route): string
    {
        return \yii\helpers\Url::to($route, true);
    }

    /** Private Nachricht in der Sprache des Empfaengers; scheitert sie, geht nichts anderes kaputt */
    public static function benachrichtigen(int $userId, string $schluessel, array $ersetzen, array $knoepfe = []): void
    {
        $klasse = 'nexus\modules\arbeitszeit\services\Benachrichtigung';
        $empfaenger = User::findOne(['id' => $userId, 'status' => User::STATUS_ENABLED]);
        if (!class_exists($klasse) || $empfaenger === null) {
            return;
        }
        $vorher = Yii::$app->language;
        try {
            $sprache = $empfaenger->language ?: (string)Yii::$app->settings->get('defaultLanguage', 'de');
            $text = strtr(Texte::in($sprache, $schluessel), $ersetzen);
            $klasse::senden($userId, self::TITEL_NACHRICHT, $text, $knoepfe);
        } catch (Throwable $e) {
            Yii::error('nexus-marktplatz: Benachrichtigung: ' . $e->getMessage(), 'nexus-marktplatz');
        } finally {
            Yii::$app->language = $vorher;
        }
    }
}
