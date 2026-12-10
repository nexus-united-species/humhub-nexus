<?php

namespace nexus\modules\agora;

use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\ui\widgets\CounterSetItem;
use humhub\helpers\Html;
use nexus\modules\agora\assets\AgoraAsset;
use nexus\modules\agora\models\Antrag;
use nexus\modules\agora\models\Stimme;
use nexus\modules\agora\models\Uebertragung;
use nexus\modules\agora\services\Ablauf;
use nexus\modules\agora\services\Regeln;
use nexus\modules\agora\services\Texte;
use Throwable;
use Yii;

class Events
{
    private const MENUE_KREIS = 105;   // direkt unter "Stream" (100), vor "Projekte & Teams" (110)

    public static function onKreisMenue($event): void
    {
        try {
            $kreis = $event->sender->space ?? null;
            if (!$kreis instanceof Space || Yii::$app->user->isGuest || !Module::istAn($kreis)) {
                return;
            }
            $c = Yii::$app->controller;
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('agora'),
                'url' => $kreis->createUrl('/nexus-agora/agora/index'),
                'icon' => 'university',
                'sortOrder' => self::MENUE_KREIS,
                'isActive' => $c !== null && $c->module !== null && $c->module->id === 'nexus-agora',
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Kreis-Menue: ' . $e->getMessage(), 'nexus-agora');
        }
    }

    /**
     * Oben im Kreiskopf (neben Beitraege/Mitgestalter/Follower): laufende Abstimmungen und Antraege in Diskussion.
     * Erscheint nur, wenn etwas laeuft. Fehlt die eigene Stimme, leuchtet der Eintrag golden ("stimm ab!").
     * Ein Klick fuehrt direkt zum Antrag (bei mehreren zur Agora).
     */
    public static function onKreisKopf($event): void
    {
        try {
            $kreis = $event->sender->space ?? null;
            $ich = Yii::$app->user->getIdentity();
            if (!$kreis instanceof Space || $ich === null || !Module::istAn($kreis)) {
                return;
            }
            $jetzt = gmdate('Y-m-d H:i:s');
            $abstimmungen = Antrag::find()->where(['cellId' => $kreis->id, 'status' => Antrag::VOTING])->andWhere(['>', 'votingEndsAt', $jetzt])->all();
            $diskussionen = Antrag::find()->where(['cellId' => $kreis->id, 'status' => Antrag::DISCUSSION])->all();
            if ($abstimmungen === [] && $diskussionen === []) {
                return;
            }
            AgoraAsset::register(Yii::$app->view);
            $ziel = fn(array $liste, string $reiter) => count($liste) === 1
                ? $kreis->createUrl('/nexus-agora/agora/ansicht', ['id' => $liste[0]->id, 'reiter' => $reiter])
                : $kreis->createUrl('/nexus-agora/agora/index');
            if ($abstimmungen !== []) {
                $fehlt = 0;
                foreach ($abstimmungen as $a) {
                    if ($a->istStimmberechtigt((int)$ich->id) && !Stimme::find()->where(['proposalId' => $a->id, 'voterId' => $ich->id])->exists()
                        && Uebertragung::aktiveVon((int)$a->id, (int)$ich->id) === null) {
                        $fehlt++;
                    }
                }
                $label = '🗳️ ' . Html::encode(Texte::t(count($abstimmungen) === 1 ? 'kopf_abstimmung' : 'kopf_abstimmungen'));
                if ($fehlt > 0) {
                    $label .= ' · <strong>' . Html::encode(Texte::t('kopf_stimm_ab')) . '</strong>';
                }
                $event->sender->counters[] = new CounterSetItem([
                    'value' => count($abstimmungen),
                    'label' => $label,
                    'url' => $ziel($abstimmungen, 'details'),
                    'linkOptions' => ['class' => 'nx-ag-kopf-eintrag' . ($fehlt > 0 ? ' nx-ag-kopf-fehlt' : ''),
                        'title' => Texte::t($fehlt > 0 ? 'kopf_titel_fehlt' : 'kopf_titel_abstimmung')],
                ]);
            }
            if ($diskussionen !== []) {
                $event->sender->counters[] = new CounterSetItem([
                    'value' => count($diskussionen),
                    'label' => '💬 ' . Html::encode(Texte::t('kopf_diskussion')),
                    'url' => $ziel($diskussionen, Regeln::istMitglied($kreis, $ich) ? 'diskussion' : 'details'),
                    'linkOptions' => ['class' => 'nx-ag-kopf-eintrag', 'title' => Texte::t('kopf_titel_diskussion')],
                ]);
            }
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Kreiskopf: ' . $e->getMessage(), 'nexus-agora');
        }
    }

    public static function onProfil($event): void
    {
        try {
            $u = $event->sender->user ?? null;
            if ($u !== null && !Yii::$app->user->isGuest) {
                $event->sender->addWidget(\nexus\modules\agora\widgets\BuergschaftKnopf::class, ['user' => $u], ['sortOrder' => 50]);
            }
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Profil: ' . $e->getMessage(), 'nexus-agora');
        }
    }

    public static function onStuendlich($event): void
    {
        try {
            Ablauf::faelligeAuswerten();
        } catch (Throwable $e) {
            Yii::error('nexus-agora: Auswerten: ' . $e->getMessage(), 'nexus-agora');
        }
    }
}
