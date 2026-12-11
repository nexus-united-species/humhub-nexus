<?php

namespace nexus\modules\gaeste;

use humhub\modules\space\models\Space;
use humhub\modules\ui\menu\MenuLink;
use humhub\modules\user\models\User;
use nexus\modules\gaeste\services\Gaeste;
use nexus\modules\gaeste\services\Texte;
use nexus\modules\gaeste\services\Zaun;
use Throwable;
use Yii;
use yii\web\ForbiddenHttpException;

class Events
{
    private const MENUE_KREIS = 640;

    /**
     * Vor jeder Aktion: ist ein Gast angemeldet, darf er nur, was der Zaun erlaubt. Abgelaufen oder ausgeladen = abmelden.
     * Fehler hier duerfen nie die Seite fuer echte Mitgestalter stoeren -- deshalb zuerst die billige Pruefung "ist Gast?".
     */
    public static function onVorAktion($event): void
    {
        if (!Yii::$app instanceof \yii\web\Application || Yii::$app->user->isGuest) {
            return;
        }
        // Die Fehlerseite selbst (z. B. nach einer Absage des Zauns) muss immer gezeigt werden duerfen
        if (Yii::$app->errorHandler->exception !== null) {
            return;
        }
        $id = (int)Yii::$app->user->id;
        if (!Gast::ist($id)) {
            return;
        }
        // Nur einmal je Anfrage entscheiden (Module und ihre Controller loesen das Ereignis je Ebene aus)
        if ($event->sender instanceof \yii\base\Module) {
            return;
        }
        $g = Gaeste::eintragVon($id);
        if ($g === null) {
            return;
        }
        if (!$g->istGueltig()) {
            Yii::$app->user->logout();
            $event->isValid = false;
            Yii::$app->response->redirect(['/nexus-gaeste/zugang/beendet']);
            return;
        }
        $route = $event->action->getUniqueId();
        // Charta zuerst (Josh, 11.12.2026). Abmelden und die Zugangsseiten selbst gehen immer.
        if ($g->charta_am === null && !str_starts_with($route, 'nexus-gaeste/zugang/') && $route !== 'user/auth/logout'
            && !str_starts_with($route, 'legal/') && !str_starts_with($route, 'live/') && !Yii::$app->request->isAjax) {
            $event->isValid = false;
            Yii::$app->response->redirect(['/nexus-gaeste/zugang/charta']);
            return;
        }
        if (Zaun::erlaubt($event->sender, $event->action, $g)) {
            return;
        }
        $event->isValid = false;
        $r = Yii::$app->request;
        if ($r->isAjax || !$r->isGet) {
            throw new ForbiddenHttpException(Texte::t('zaun_gesperrt'));
        }
        $kreis = $g->kreis;
        Yii::$app->response->redirect($kreis !== null ? $kreis->createUrl() : ['/nexus-gaeste/zugang/beendet']);
    }

    /** Menuepunkt "Gaeste" im Kreis: fuer die Kreisleitung immer (zum Einschalten), fuer Mitgestalter, wenn eingeschaltet */
    public static function onKreisMenue($event): void
    {
        try {
            $kreis = $event->sender->space ?? null;
            $ich = Yii::$app->user->getIdentity();
            if (!$kreis instanceof Space || !$ich instanceof User || Gast::ist((int)$ich->id)) {
                return;
            }
            if (!Gaeste::istLeitung($kreis, $ich) && !Gaeste::darfEinladen($kreis, $ich)) {
                return;
            }
            $c = Yii::$app->controller;
            $event->sender->addEntry(new MenuLink([
                'label' => Texte::t('gaeste'),
                'url' => $kreis->createUrl('/nexus-gaeste/kreis/index'),
                'icon' => 'user-plus',
                'sortOrder' => self::MENUE_KREIS,
                'isActive' => $c !== null && $c->module !== null && $c->module->id === 'nexus-gaeste' && $c->id === 'kreis',
            ]));
        } catch (Throwable $e) {
            Yii::error('nexus-gaeste: Kreis-Menue: ' . $e->getMessage(), 'nexus-gaeste');
        }
    }

    /** Obere Leiste fuer Gaeste: statt Kreise/Kalender/Marktplatz ... nur "Mein Kreis" */
    public static function onObenMenue($event): void
    {
        try {
            if (Yii::$app->user->isGuest || !Gast::ist((int)Yii::$app->user->id)) {
                return;
            }
            $g = Gaeste::eintragVon((int)Yii::$app->user->id);
            $menue = $event->sender;
            foreach ($menue->getEntries() as $eintrag) {
                $menue->removeEntry($eintrag);
            }
            if ($g?->kreis !== null) {
                $menue->addEntry(new MenuLink([
                    'label' => $g->kreis->name,
                    'url' => $g->kreis->createUrl(),
                    'icon' => 'dot-circle-o',
                    'sortOrder' => 100,
                    'isActive' => true,
                ]));
                $menue->addEntry(new MenuLink([
                    'label' => Texte::t('menue_mitgestalter_werden'),
                    'url' => ['/nexus-gaeste/zugang/aufstieg'],
                    'icon' => 'seedling',
                    'sortOrder' => 200,
                ]));
            }
        } catch (Throwable $e) {
            Yii::error('nexus-gaeste: Leiste: ' . $e->getMessage(), 'nexus-gaeste');
        }
    }

    /**
     * Aufstieg: Hat sich ein Gast mit seiner E-Mail bei Authentik registriert, verknuepft HumHub die erste Anmeldung mit dem
     * Gastkonto. Daran erkennen wir: Gast + Anmeldung ueber einen Dienst (Authentik) = er ist jetzt Mitgestalter.
     */
    public static function onAngemeldet($event): void
    {
        try {
            $u = $event->user ?? null;
            if (!$u instanceof User || !Gast::ist((int)$u->id)) {
                return;
            }
            // AuthController meldet nur Anmeldungen ueber einen Dienst (Authentik) -- nie den Gast-Schluessel
            $g = Gaeste::eintragVon((int)$u->id);
            if ($g !== null) {
                Gaeste::aufsteigen($g);
            }
        } catch (Throwable $e) {
            Yii::error('nexus-gaeste: Aufstieg: ' . $e->getMessage(), 'nexus-gaeste');
        }
    }

    public static function onTaeglich($event): void
    {
        try {
            Gaeste::abgelaufeneStilllegen();
        } catch (Throwable $e) {
            Yii::error('nexus-gaeste: taeglich: ' . $e->getMessage(), 'nexus-gaeste');
        }
    }
}
