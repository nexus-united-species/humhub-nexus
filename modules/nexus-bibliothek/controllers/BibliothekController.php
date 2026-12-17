<?php

namespace nexus\modules\bibliothek\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\linklist\models\Category;
use humhub\modules\linklist\models\Link;
use humhub\modules\space\models\Space;
use nexus\modules\bibliothek\Module;
use Yii;
use yii\web\NotFoundHttpException;

/** Die Bibliothek: Kategorien zugeklappt, Links einer Kategorie werden beim Aufklappen geladen (nur lesen). */
class BibliothekController extends Controller
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionIndex()
    {
        [$modul, $kreis] = $this->kreis();
        $kategorien = Category::find()->contentContainer($kreis)->readable()->orderBy(['sort_order' => SORT_ASC])->all();
        $anzahl = [];
        $zeilen = Link::find()->select(['linklist_link.category_id', 'n' => 'COUNT(*)'])->contentContainer($kreis)->readable()
            ->groupBy('linklist_link.category_id')->asArray()->all();
        foreach ($zeilen as $z) {
            $anzahl[(int)$z['category_id']] = (int)$z['n'];
        }
        $this->view->title = $modul->text($modul->titel, \nexus\modules\bibliothek\services\Texte::t('menue'));
        return $this->render('index', [
            'modul' => $modul,
            'kreis' => $kreis,
            'kategorien' => $kategorien,
            'anzahl' => $anzahl,
            'istMitglied' => $kreis->isMember(),
        ]);
    }

    public function actionKategorie($id)
    {
        [, $kreis] = $this->kreis();
        $kategorie = Category::find()->where(['linklist_category.id' => (int)$id])->contentContainer($kreis)->readable()->one();
        if ($kategorie === null) {
            throw new NotFoundHttpException();
        }
        $links = Link::find()->where(['category_id' => $kategorie->id])->contentContainer($kreis)->readable()
            ->orderBy(['sort_order' => SORT_ASC])->all();
        return $this->renderAjax('_links', ['links' => $links]);
    }

    /** @return array{0: Module, 1: Space} */
    private function kreis(): array
    {
        $modul = Module::instanz();
        $kreis = $modul !== null && $modul->kreis > 0 ? Space::findOne($modul->kreis) : null;
        if ($kreis === null || !$kreis->moduleManager->isEnabled('linklist')) {
            throw new NotFoundHttpException();
        }
        return [$modul, $kreis];
    }
}
