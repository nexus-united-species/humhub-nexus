<?php

namespace nexus\modules\orientierung\controllers;

use humhub\modules\cfiles\controllers\UploadController;
use humhub\modules\cfiles\models\File;
use humhub\modules\cfiles\models\Folder;
use humhub\modules\cfiles\permissions\ManageFiles;
use humhub\modules\content\models\Content;
use humhub\modules\file\models\File as ModelFile;
use ReflectionMethod;
use Throwable;
use Yii;
use yii\web\HttpException;

/**
 * Ersetzt die Upload-Aktionen des Dateibereichs (cfiles), siehe Events::onAnfrage(). Geaendert ist nur "import".
 *
 * Neue Office-Dokumente (Modul euro-office, ebenso onlyoffice) entstehen als lose Datei; danach bittet das Skript
 * des Dateibereichs, sie in den aktuellen Ordner zu haengen (upload/import). cfiles verlangt dafuer ueber
 * Folder::moveItem() das Recht "Dateien verwalten" -- das haben in den meisten Kreisen nur Besitz, Admins und
 * Moderatoren. Bei allen anderen scheiterte das Einhaengen; die Fehlermeldung kam nicht an (cfiles antwortet mit
 * "errors", das Skript liest "error"), die Datei blieb unsichtbar liegen (gemeldet 15.12.2026, Kreis 30).
 *
 * Wer "Dateien verwalten" darf, bekommt unveraendert das Original. Fuer alle anderen gilt: Wer im Kreis Dateien
 * hochladen darf (Zugriffsregel des Controllers, WriteAccess), darf auch seine EIGENEN, noch nirgends
 * eingehaengten Dateien einhaengen -- fremde oder schon zugeordnete Dateien nicht.
 */
class DateiImportController extends UploadController
{
    public function actionImport($fid)
    {
        if ($this->contentContainer->can(ManageFiles::class)) {
            return parent::actionImport($fid);
        }

        $guids = Yii::$app->request->post('guids');
        $guids = is_string($guids) ? array_map('trim', explode(',', $guids)) : $guids;
        if (!is_array($guids)) {
            throw new HttpException(400);
        }

        $ordner = Folder::findOne($fid);
        if ($ordner === null
            || (int)$ordner->content->contentcontainer_id !== (int)$this->contentContainer->contentcontainer_id
            || $ordner->isAllPostedFiles()) {
            throw new HttpException(404);
        }

        $fehler = [];
        foreach ($guids as $guid) {
            $meldung = $this->einhaengen((string)$guid, $ordner);
            if ($meldung !== null) {
                $fehler[] = $meldung;
            }
        }

        if ($fehler) {
            array_unshift($fehler, Yii::t('CfilesModule.base', 'Some files could not be imported: '));
        }

        // "error" zusaetzlich zu "errors": das Skript des Dateibereichs zeigt nur "error" an
        return $this->asJson([
            'success' => empty($fehler),
            'errors' => $fehler,
            'error' => $fehler ? implode(' ', $fehler) : null,
        ]);
    }

    /** Gibt null zurueck, wenn es geklappt hat, sonst eine Fehlermeldung. */
    private function einhaengen(string $guid, Folder $ordner): ?string
    {
        $datei = ModelFile::findOne(['guid' => $guid]);
        $nichtGefunden = Yii::t('CfilesModule.base', 'Could not import file with guid {guid}. File not found', ['guid' => $guid]);
        if ($datei === null) {
            return $nichtGefunden;
        }
        // Nur eigene Dateien, die noch an nichts haengen -- sonst liesse sich jede fremde Datei in den Kreis holen
        if (!empty($datei->object_model) || (int)$datei->created_by !== (int)Yii::$app->user->id) {
            Yii::warning("nexus-orientierung: Datei $guid nicht eingehaengt (fremd oder schon zugeordnet)", 'nexus-orientierung');
            return $nichtGefunden;
        }

        try {
            $datei->show_in_stream = false;

            $eintrag = new File($this->contentContainer);
            $eintrag->setFileContent($datei);
            $eintrag->parent_folder_id = $ordner->id;
            $eintrag->setTitle($this->freierName($ordner, $eintrag->getTitle()));
            // wie das Original nach dem Verschieben
            $eintrag->visibility = Content::VISIBILITY_PRIVATE;

            if (!$eintrag->save()) {
                return implode(' ', $eintrag->getFirstErrors());
            }
            if ($eintrag->baseFile->hasErrors()) {
                return implode(' ', $eintrag->baseFile->getFirstErrors());
            }
        } catch (Throwable $e) {
            Yii::error('nexus-orientierung (Datei einhaengen): ' . $e->getMessage(), 'nexus-orientierung');
            return $nichtGefunden;
        }

        return null;
    }

    /**
     * Gleicher Name im Ordner -> "Name(1).xlsx" usw., mit derselben Funktion wie cfiles selbst
     * (Folder::getAddedFileName ist dort nicht oeffentlich). Fehlt sie nach einem Update, bleibt der Name.
     */
    private function freierName(Folder $ordner, string $name): string
    {
        try {
            $methode = new ReflectionMethod($ordner, 'getAddedFileName');
            $methode->setAccessible(true);
            return (string)$methode->invoke($ordner, $name);
        } catch (Throwable $e) {
            return $name;
        }
    }
}
