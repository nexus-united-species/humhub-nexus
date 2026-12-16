<?php

namespace nexus\modules\orientierung\controllers;

use humhub\modules\linklist\controllers\LinklistController;
use humhub\modules\linklist\models\Category;
use humhub\modules\linklist\models\Link;
use Yii;
use yii\web\HttpException;

/**
 * Ersetzt die Seite der Linkliste (Marktplatz-Modul "linklist"), siehe Events::onAnfrage(). Geaendert ist nur "index",
 * dazu kommt "kategorie".
 *
 * Das Original laedt alle Links eines Kreises auf eine Seite, jeden mit Gefaellt-mir- und Kommentar-Knopf. Bei einer
 * grossen Sammlung (Kreis 2, rund 930 Links) wurden das 2,7 MB und 3-5 Sekunden, am Handy deutlich mehr. Ab
 * SCHWELLE Links zeigt die Seite deshalb nur die Kategorien, zugeklappt mit Anzahl; die Links einer Kategorie
 * kommen erst beim Aufklappen (Aktion "kategorie", gleiche Darstellung und Rechte wie im Original).
 * Kleine Linklisten und solche mit nur einer Kategorie bleiben unveraendert.
 */
class LinklisteController extends LinklistController
{
    /** Bis zu so vielen Links bleibt die Seite wie im Original. */
    public const SCHWELLE = 40;

    public function actionIndex()
    {
        $anzahl = $this->linkAnzahl();
        // Nur eine Kategorie: Zuklappen braechte nichts
        if (array_sum($anzahl) <= self::SCHWELLE || count($anzahl) < 2) {
            return parent::actionIndex();
        }

        $kategorien = Category::find()
            ->contentContainer($this->contentContainer)
            ->readable()
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        return $this->render('@nexus-orientierung/views/linkliste/index', [
            'contentContainer' => $this->contentContainer,
            'categories' => $kategorien,
            'anzahl' => $anzahl,
            'accessLevel' => $this->accessLevel,
        ]);
    }

    /** Die Links einer Kategorie, als Ausschnitt zum Einsetzen in die zugeklappte Seite */
    public function actionKategorie($category_id)
    {
        $kategorie = Category::find()
            ->where(['linklist_category.id' => (int)$category_id])
            ->contentContainer($this->contentContainer)
            ->readable()
            ->one();
        if ($kategorie === null) {
            throw new HttpException(404);
        }

        $links = Link::find()
            ->where(['category_id' => $kategorie->id])
            ->contentContainer($this->contentContainer)
            ->readable()
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        return $this->renderAjax('@nexus-orientierung/views/linkliste/_links', [
            'contentContainer' => $this->contentContainer,
            'category' => $kategorie,
            'links' => $links,
            'accessLevel' => $this->accessLevel,
        ]);
    }

    /** @return array<int,int> Kategorie => Zahl der lesbaren Links */
    private function linkAnzahl(): array
    {
        $zeilen = Link::find()
            ->select(['linklist_link.category_id', 'n' => 'COUNT(*)'])
            ->contentContainer($this->contentContainer)
            ->readable()
            ->groupBy('linklist_link.category_id')
            ->asArray()
            ->all();
        $anzahl = [];
        foreach ($zeilen as $z) {
            $anzahl[(int)$z['category_id']] = (int)$z['n'];
        }
        return $anzahl;
    }
}
