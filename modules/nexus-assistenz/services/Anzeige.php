<?php

namespace nexus\modules\assistenz\services;

use humhub\modules\mail\models\Message;
use nexus\modules\assistenz\Module;
use Yii;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

class Anzeige
{
    public static function unterUnterhaltung(Module $modul, Message $nachricht): string
    {
        $dienst = new Assistenz($modul);
        $ich = (int)Yii::$app->user->id;
        $inhaber = $dienst->inhaber();
        $namen = $dienst->namen();
        if ($inhaber === null || $namen === '' || !$dienst->unterhaltungZuZweit($nachricht)) {
            return '';
        }
        $werte = ['{inhaber}' => $inhaber->displayName, '{namen}' => $namen];

        if ($ich === $modul->inhaber) {
            return self::leisteFuerInhaber($dienst, $nachricht, $werte);
        }
        if (in_array($ich, $dienst->assistenzIds(), true) || $dienst->istPrivat($nachricht)) {
            return '';
        }
        // Gegenueber: vor dem Schreiben sehen, wer mitliest
        $text = $dienst->liestMit($nachricht) ? Texte::t('liest_mit', $werte) . ' ' . Texte::t('hinweis', $werte) : Texte::t('hinweis', $werte);
        return Html::tag('div', Html::encode($text), ['class' => 'nx-as-hinweis', 'role' => 'note']);
    }

    private static function leisteFuerInhaber(Assistenz $dienst, Message $nachricht, array $werte): string
    {
        if ($dienst->istPrivat($nachricht)) {
            $text = Texte::t('privat', $werte);
            $knopf = self::knopf('dazu', $nachricht, Texte::t('knopf_dazu', $werte), null);
        } else {
            $text = Texte::t($dienst->liestMit($nachricht) ? 'liest_mit' : 'kommt_dazu', $werte);
            $knopf = self::knopf('nur-ich', $nachricht, Texte::t('knopf_nur_ich', $werte), Texte::t('frage_nur_ich', $werte));
        }
        return Html::tag('div', Html::tag('span', Html::encode($text)) . $knopf, ['class' => 'nx-as-leiste']);
    }

    private static function knopf(string $aktion, Message $nachricht, string $beschriftung, ?string $frage): string
    {
        $formular = Html::beginForm(Url::to(['/nexus-assistenz/unterhaltung/' . $aktion, 'id' => $nachricht->id]), 'post', [
            'class' => 'nx-as-formular',
            'data-nx-as-frage' => $frage,
            'data-pjax' => '0',
        ]);
        return $formular . Html::submitButton(Html::encode($beschriftung), ['class' => 'btn btn-sm btn-light']) . Html::endForm();
    }

    /** Daten fuer das Skript: an wen der Hinweis gebunden ist und wie er lautet */
    public static function skriptDaten(Module $modul): void
    {
        $dienst = new Assistenz($modul);
        $ich = (int)Yii::$app->user->id;
        $inhaber = $dienst->inhaber();
        $namen = $dienst->namen();
        $daten = ['guid' => '', 'hinweis' => ''];
        if ($inhaber !== null && $namen !== '' && $ich !== $modul->inhaber && !in_array($ich, $dienst->assistenzIds(), true)) {
            $daten = [
                'guid' => $inhaber->guid,
                'hinweis' => Texte::t('hinweis', ['{inhaber}' => $inhaber->displayName, '{namen}' => $namen]),
            ];
        }
        Yii::$app->view->registerJs('window.nexusAssistenz = ' . Json::htmlEncode($daten) . ';', View::POS_HEAD, 'nexus-assistenz-daten');
    }
}
