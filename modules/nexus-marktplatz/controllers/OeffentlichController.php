<?php

namespace nexus\modules\marktplatz\controllers;

use humhub\components\Controller;
use nexus\modules\marktplatz\services\Bilder;
use nexus\modules\marktplatz\services\Oeffentlich;
use Yii;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Oeffentliches Schaufenster fuer die eigene Webseite, ohne Anmeldung:
 *   GET /nexus-marktplatz/oeffentlich/anzeigen?sprache=de   (JSON, CORS nur fuer die eingestellten Webseiten)
 *   GET /nexus-marktplatz/oeffentlich/bild?d=<datei>&k=1    (nur Bilder oeffentlicher, laufender Anzeigen)
 * Was oeffentlich ist und was nicht: siehe services/Oeffentlich.
 */
class OeffentlichController extends Controller
{
    private function kopf(int $sekunden): void
    {
        $antwort = Yii::$app->response;
        $herkunft = (string)Yii::$app->request->headers->get('Origin');
        if (in_array($herkunft, Oeffentlich::webseiten(), true)) {
            $antwort->headers->set('Access-Control-Allow-Origin', $herkunft);
        }
        $antwort->headers->set('Vary', 'Origin');
        header_remove('Pragma');
        header_remove('Expires');
        $antwort->headers->set('Cache-Control', 'public, max-age=' . $sekunden);
        $antwort->headers->set('X-Robots-Tag', 'noindex');
        $antwort->headers->set('X-Content-Type-Options', 'nosniff');
    }

    public function actionAnzeigen(string $sprache = 'de')
    {
        if (!Yii::$app->request->isGet) {
            throw new MethodNotAllowedHttpException();
        }
        $this->kopf(300);
        Yii::$app->response->format = Response::FORMAT_JSON;
        return Oeffentlich::daten($sprache);
    }

    public function actionBild(string $d, int $k = 0)
    {
        if (!Oeffentlich::bildErlaubt($d) || ($pfad = Bilder::pfad($d, $k === 1)) === null) {
            throw new NotFoundHttpException();
        }
        $this->kopf(86400);
        return Yii::$app->response->sendFile($pfad, $d, ['mimeType' => Bilder::MIME[pathinfo($d, PATHINFO_EXTENSION)] ?? 'application/octet-stream', 'inline' => true]);
    }
}
