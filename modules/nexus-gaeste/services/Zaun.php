<?php

namespace nexus\modules\gaeste\services;

use humhub\modules\comment\models\Comment;
use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\models\Content;
use humhub\modules\file\models\File;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\models\RecordMap;
use nexus\modules\gaeste\models\GastEintrag;
use Throwable;
use Yii;
use yii\base\Action;
use yii\base\Controller;

/**
 * Der Zaun: Ein Gast ist technisch angemeldet -- ohne Zaun duerfte er ueberall hin, wo angemeldete Menschen hinduerfen
 * (andere Kreise, Mitgliederliste, Marktplatz, oeffentliche Beitraege anderer Kreise). Deshalb gilt fuer Gaeste eine
 * Erlaubnisliste: alles, was nicht ausdruecklich erlaubt ist, ist zu. Grundsatz: lieber eine Funktion zu wenig als ein Blick
 * in einen fremden Kreis.
 *
 * Erlaubt:
 *  - alles im eigenen Kreis (Seiten des Kreises), ausser Menschen einladen
 *  - Kommentare, Gefaellt-mir, Reaktionen, Dateien, Inhalts-Aktionen -- nur fuer Inhalte des eigenen Kreises
 *  - eigene Nachrichten lesen und beantworten (keine neuen Unterhaltungen beginnen)
 *  - Benachrichtigungen, Live-Aktualisierung, Video-Treffen, Sprache waehlen, Nutzungsbedingungen, Abmelden, diese Seiten
 */
class Zaun
{
    /** Ganze Module, die ein Gast braucht und die nichts aus fremden Kreisen zeigen */
    private const FREIE_MODULE = ['nexus-gaeste', 'legal', 'tour', 'notification', 'live', 'jitsi-meet', 'nexus-orientierung'];

    /** Einzelne Routen ausserhalb eines Kreises */
    private const FREIE_ROUTEN = ['user/auth/logout', 'user/auth/external', 'nexus-translate/sprache/setzen', 'nexus-translate/sprache/index',
        'file/file/upload', 'error/index', 'site/error'];

    /** Nachrichten: alles ausser neue Unterhaltungen und die Personensuche */
    private const MAIL_GESPERRT = ['mail/mail/create', 'mail/mail/search-user', 'mail/mail/add-user', 'mail/mail/search'];

    /** Im eigenen Kreis gesperrt */
    private const KREIS_GESPERRT = ['space/membership/invite', 'space/membership/invite-by-link', 'nexus-gaeste/kreis/einladen'];

    /** Module, deren Aktionen sich auf einen Inhalt beziehen: der Inhalt muss im eigenen Kreis liegen */
    private const INHALT_MODULE = ['comment', 'like', 'content', 'file', 'nexus-reaktionen', 'nexus-translate'];

    /**
     * @return bool true = darf
     */
    public static function erlaubt(Controller $controller, Action $action, GastEintrag $g): bool
    {
        $route = $action->getUniqueId();
        $modul = explode('/', $route)[0];

        if ($controller instanceof ContentContainerController) {
            $c = $controller->contentContainer;
            if ($c instanceof Space) {
                return (int)$c->id === (int)$g->space_id && !in_array($route, self::KREIS_GESPERRT, true);
            }
            if ($c instanceof User) {
                return (int)$c->id === (int)$g->user_id;   // nur das eigene Profil
            }
        }
        if (in_array($modul, self::FREIE_MODULE, true) || in_array($route, self::FREIE_ROUTEN, true)) {
            return true;
        }
        if ($modul === 'mail') {
            return !in_array($route, self::MAIL_GESPERRT, true);
        }
        if (in_array($modul, self::INHALT_MODULE, true)) {
            return self::inhaltImKreis($route, (int)$g->space_id, (int)$g->user_id);
        }
        return false;
    }

    /** Sucht den Inhalt, um den es geht, aus den ueblichen Parametern. Nicht gefunden = nicht erlaubt. */
    private static function inhaltImKreis(string $route, int $kreisId, int $userId): bool
    {
        $r = Yii::$app->request;
        $p = fn(string $name) => $r->get($name, $r->post($name));
        try {
            $content = null;
            if (str_starts_with($route, 'comment/')) {
                $kommentarId = (int)($p('id') ?: $p('commentId') ?: $p('parentCommentId'));
                $content = $kommentarId ? Comment::findOne($kommentarId)?->content : null;
                $content ??= ($cid = (int)$p('contentId')) ? Content::findOne($cid) : null;
            } elseif (str_starts_with($route, 'like/')) {
                $content = RecordMap::getById((int)$p('recordId'), \humhub\modules\content\interfaces\ContentProvider::class)?->content;
            } elseif ($route === 'nexus-reaktionen/reaktion/setzen') {
                $content = $p('contentModel') === 'R'
                    ? RecordMap::getById((int)$p('contentId'), \humhub\modules\content\interfaces\ContentProvider::class)?->content : null;
            } elseif (str_starts_with($route, 'nexus-reaktionen/nachricht/')) {
                return true;   // Reaktionen in eigenen Nachrichten; der Controller prueft die Teilnahme
            } elseif ($route === 'nexus-reaktionen/liste/index') {
                return true;   // liest nur Reaktionen zu Eintraegen, die auf der Seite stehen; der Controller prueft die Sichtbarkeit
            } elseif (str_starts_with($route, 'file/')) {
                return self::dateiImKreis((string)$p('guid'), $kreisId, $userId);
            } elseif (str_starts_with($route, 'content/')) {
                $content = ($cid = (int)($p('id') ?: $p('contentId'))) ? Content::findOne($cid) : null;
            } elseif (str_starts_with($route, 'nexus-translate/translate/')) {
                $content = self::uebersetzungsInhalt((string)$p('type'), (int)$p('id'));
            }
            return $content instanceof Content && self::inhaltGehoert($content, $kreisId);
        } catch (Throwable $e) {
            Yii::warning('nexus-gaeste: Zaun ' . $route . ': ' . $e->getMessage(), 'nexus-gaeste');
            return false;
        }
    }

    private static function inhaltGehoert(Content $content, int $kreisId): bool
    {
        $c = $content->container;
        return $c instanceof Space && (int)$c->id === $kreisId;
    }

    private static function dateiImKreis(string $guid, int $kreisId, int $userId): bool
    {
        $datei = $guid !== '' ? File::findOne(['guid' => $guid]) : null;
        if ($datei === null) {
            return false;
        }
        if ((int)$datei->created_by === $userId) {
            return true;   // eigene Uploads (z. B. noch nicht abgeschickt)
        }
        $objekt = $datei->object_model && class_exists($datei->object_model) ? $datei->getPolymorphicRelation() : null;
        $content = $objekt?->content ?? null;
        return $content instanceof Content && self::inhaltGehoert($content, $kreisId);
    }

    /** Uebersetzen-Knopf: nur Beitraege und Kommentare (alles andere bleibt fuer Gaeste unuebersetzt) */
    private static function uebersetzungsInhalt(string $typ, int $id): ?Content
    {
        if ($typ === 'comment') {
            return Comment::findOne($id)?->content;
        }
        if ($typ === '' || $typ === 'post') {
            return \humhub\modules\post\models\Post::findOne($id)?->content;
        }
        return null;
    }
}
