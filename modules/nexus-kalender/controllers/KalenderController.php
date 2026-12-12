<?php

namespace nexus\modules\kalender\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\post\models\Post;
use humhub\modules\post\permissions\CreatePost;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use nexus\modules\kalender\Module;
use nexus\modules\kalender\services\Datei;
use nexus\modules\kalender\services\Texte;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;

/** Die Seite mit dem Kalender, die Datei selbst, das Deckblatt, Herunterladen und das Teilen in einen Kreis (nur Angemeldete). */
class KalenderController extends Controller
{
    private const FLASH = 'nx-kalender';

    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            [ControllerAccess::RULE_POST => ['teilen']],
        ];
    }

    public function actionIndex()
    {
        $modul = Module::instanz();
        return $this->render('index', [
            'modul' => $modul,
            'vorhanden' => is_file($modul->datei('index.html')),
            'teilenKreise' => $modul->entwurf ? [] : $this->teilenKreise(),
            'oeffentlicheAdresse' => $modul->oeffentlichAktiv() ? Url::to(['/nexus-kalender/oeffentlich/index'], true) : null,
            'megabyte' => Datei::megabyte(),
            'meldung' => Yii::$app->session->getFlash(self::FLASH),
        ]);
    }

    /** Die Kalender-Datei selbst, fuer den Rahmen auf der Seite und fuer "In neuem Tab oeffnen" */
    public function actionInhalt()
    {
        return Datei::inhalt();
    }

    public function actionDeckblatt()
    {
        return Datei::deckblatt();
    }

    /** Die Kalender-Datei zum Speichern -- nicht, solange er ein Entwurf ist */
    public function actionHerunterladen()
    {
        if (Module::instanz()->entwurf) {
            throw new NotFoundHttpException();
        }
        return Datei::herunterladen();
    }

    public function actionTeilen()
    {
        $modul = Module::instanz();
        $ziel = null;
        foreach ($modul->entwurf ? [] : $this->teilenKreise() as $kreis) {
            if ((int)$kreis->id === (int)Yii::$app->request->post('kreis')) {
                $ziel = $kreis;
            }
        }
        if ($ziel === null) {
            Yii::$app->session->setFlash(self::FLASH, Texte::t('teilen_fehler'));
            return $this->redirect(['index']);
        }
        $satz = trim(mb_substr((string)Yii::$app->request->post('text'), 0, 1000));
        $post = new Post($ziel);
        $post->message = '📅 **' . Texte::titel() . "**\n\n"
            . ($satz !== '' ? $satz . "\n\n" : '')
            . (is_file($modul->datei('deckblatt.jpg')) ? '![' . Texte::titel() . '](' . Url::to(['deckblatt'], true) . ")\n\n" : '')
            . '[' . Texte::t('ansehen') . '](' . Url::to(['index'], true) . ')';
        if (!$post->save()) {
            Yii::$app->session->setFlash(self::FLASH, Texte::t('teilen_fehler'));
            return $this->redirect(['index']);
        }
        return $this->redirect($post->content->getUrl());
    }

    /** @return Space[] Kreise, in denen die Person Mitgestalter ist und schreiben darf */
    private function teilenKreise(): array
    {
        $kreise = Space::find()
            ->innerJoin('space_membership m', 'm.space_id = space.id')
            ->where(['m.user_id' => (int)Yii::$app->user->id, 'm.status' => Membership::STATUS_MEMBER, 'space.status' => Space::STATUS_ENABLED])
            ->orderBy(['space.sort_order' => SORT_ASC, 'space.name' => SORT_ASC])
            ->all();
        return array_values(array_filter($kreise, static fn(Space $k) => $k->getPermissionManager()->can(new CreatePost())));
    }
}
