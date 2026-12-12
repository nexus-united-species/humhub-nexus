<?php

namespace nexus\modules\kalender\services;

use nexus\modules\kalender\Module;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/** Ausliefern der Kalender-Datei und des Deckblatts -- gemeinsam fuer die Portalseite und die oeffentliche Seite. */
class Datei
{
    /** Nur fuer die Kalender-Datei: Sie braucht Skripte und Stile direkt im HTML, laedt aber nichts von aussen. */
    public const CSP = "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data:; font-src data:; frame-ancestors 'self'";

    /** Die Kalender-Datei zum Anzeigen (im Rahmen oder in eigenem Tab) */
    public static function inhalt(): Response
    {
        $antwort = self::senden('index.html', 'text/html; charset=utf-8');
        self::eigeneSicherheitsregeln($antwort);
        return $antwort;
    }

    public static function deckblatt(): Response
    {
        return self::senden('deckblatt.jpg', 'image/jpeg');
    }

    /**
     * Die Kalender-Datei zum Speichern. Sie kommt ohne Internet aus (alles steckt darin) und oeffnet sich in jedem
     * Browser. Dieselben Sicherheitsregeln, falls ein Browser sie doch direkt anzeigt.
     */
    public static function herunterladen(): Response
    {
        $antwort = self::senden('index.html', 'text/html; charset=utf-8', Module::instanz()->downloadName());
        self::eigeneSicherheitsregeln($antwort);
        return $antwort;
    }

    /** Groesse der Kalender-Datei in MB (gerundet), 0 = keine Datei */
    public static function megabyte(): int
    {
        $pfad = Module::instanz()->datei('index.html');
        return is_file($pfad) ? max(1, (int)round(filesize($pfad) / 1048576)) : 0;
    }

    /**
     * @param string|null $speichernAls  gesetzt = als Datei zum Speichern statt zum Anzeigen
     */
    private static function senden(string $name, string $typ, ?string $speichernAls = null): Response
    {
        $pfad = Module::instanz()->datei($name);
        if (!is_file($pfad)) {
            throw new NotFoundHttpException();
        }
        $antwort = Yii::$app->response;
        // Kein Zwischenspeichern ohne Nachfrage: Eine neue Fassung soll sofort ankommen, und unveraendert spart die
        // Nachfrage die rund 12 MB.
        $kennung = '"' . md5(filemtime($pfad) . '-' . filesize($pfad) . ($speichernAls !== null ? '-d' : '')) . '"';
        $antwort->headers->set('ETag', $kennung);
        $antwort->headers->set('Cache-Control', 'private, no-cache');
        $antwort->headers->set('X-Content-Type-Options', 'nosniff');
        if (Yii::$app->request->headers->get('If-None-Match') === $kennung) {
            $antwort->statusCode = 304;
            return $antwort;
        }
        return $antwort->sendFile($pfad, $speichernAls ?? $name, ['inline' => $speichernAls === null, 'mimeType' => $typ]);
    }

    /**
     * Erst unmittelbar vor dem Senden: HumHub setzt seine eigenen Sicherheitsregeln (mit Nonce) zusaetzlich, und
     * damit liefe die Datei nicht. Die Regeln gelten nur fuer diese eine Antwort.
     */
    private static function eigeneSicherheitsregeln(Response $antwort): void
    {
        $antwort->on(Response::EVENT_AFTER_PREPARE, static function ($event) {
            $kopf = $event->sender->headers;
            foreach ($kopf->toArray() as $name => $wert) {
                if (stripos($name, 'content-security-policy') !== false) {
                    $kopf->remove($name);
                }
            }
            $kopf->set('Content-Security-Policy', self::CSP);
            $kopf->set('X-Robots-Tag', 'noindex, nofollow');
        });
    }
}
