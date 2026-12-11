<?php

namespace nexus\modules\gaeste;

use nexus\modules\gaeste\models\GastEintrag;
use WeakMap;
use Yii;

/**
 * Fuer andere Module: "Ist dieses Konto (noch) ein Gast?" Aufruf ohne harte Abhaengigkeit:
 *   class_exists(\nexus\modules\gaeste\Gast::class) && \nexus\modules\gaeste\Gast::ist($id)
 * (ist das Modul aus, kennt HumHub die Klasse nicht). Gemerkt je Anfrage -- im Worker-Modus von FrankenPHP
 * lebten statische Werte ueber viele Anfragen weiter, deshalb an das Anfrage-Objekt gebunden.
 */
class Gast
{
    private static ?WeakMap $merk = null;

    /** @return array<int, true> user_id => true aller Konten, die noch Gast sind */
    private static function alle(): array
    {
        $anfrage = Yii::$app->has('request', true) ? Yii::$app->request : null;
        if ($anfrage === null) {
            return self::laden();
        }
        self::$merk ??= new WeakMap();
        return self::$merk[$anfrage] ??= self::laden();
    }

    private static function laden(): array
    {
        try {
            $ids = GastEintrag::find()->select('user_id')->where(['aufgestiegen_am' => null])->column();
        } catch (\Throwable $e) {
            return [];
        }
        return array_fill_keys(array_map('intval', $ids), true);
    }

    public static function ist(?int $userId): bool
    {
        return $userId !== null && isset(self::alle()[$userId]);
    }

    /** @return int[] */
    public static function ids(): array
    {
        return array_keys(self::alle());
    }

    public static function vergessen(): void
    {
        self::$merk = null;
    }
}
