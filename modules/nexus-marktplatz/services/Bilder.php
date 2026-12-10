<?php

namespace nexus\modules\marktplatz\services;

use nexus\modules\marktplatz\Module;
use RuntimeException;
use Yii;

/**
 * Bilder der Anzeigen (gleiche Bauweise wie im Wissensbereich):
 * - AUSSERHALB des oeffentlichen Web-Verzeichnisses (Vorgabe /data/nexus-marktplatz-bilder), ausgeliefert nur
 *   ueber markt/bild an angemeldete Menschen.
 * - Dateiname = Pruefsumme des Inhalts. Nur PNG, JPEG, GIF, WebP -- am Inhalt geprueft. SVG bewusst nicht.
 * - Grosse Fotos werden auf 1600 px verkleinert (Handy-Drehung beachtet); dazu eine kleine Fassung (480 px)
 *   fuer Liste und Kachel.
 */
class Bilder
{
    public const MAX_BYTES = 15 * 1024 * 1024;
    private const MAX_BREITE = 1600;
    private const KLEIN_BREITE = 480;
    private const TYPEN = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    public const MIME = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    private const NAME_MUSTER = '/^[a-f0-9]{40}\.(png|jpg|gif|webp)$/';

    public static function wurzel(): string
    {
        $modul = Module::instanz();
        $pfad = $modul !== null && $modul->bilderPfad !== '' ? (string)Yii::getAlias($modul->bilderPfad)
            : dirname((string)Yii::getAlias('@config')) . '/nexus-marktplatz-bilder';
        return rtrim($pfad, '/');
    }

    /**
     * @return string|null Dateiname, oder null, wenn es kein unterstuetztes Bild ist
     * @throws RuntimeException wenn der Ordner nicht beschreibbar ist
     */
    public static function speichern(string $bytes): ?string
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || !isset(self::TYPEN[$info[2]])) {
            return null;
        }
        $endung = self::TYPEN[$info[2]];
        $gross = self::verkleinern($bytes, $endung, self::MAX_BREITE);
        $ordner = self::wurzel();
        if (!is_dir($ordner) && !@mkdir($ordner, 0750, true) && !is_dir($ordner)) {
            throw new RuntimeException('bilder_ordner');
        }
        $name = sha1($gross) . '.' . $endung;
        if (!is_file("$ordner/$name")) {
            if (@file_put_contents("$ordner/$name", $gross, LOCK_EX) === false) {
                throw new RuntimeException('bilder_ordner');
            }
            @file_put_contents($ordner . '/' . self::kleinName($name), self::verkleinern($gross, $endung, self::KLEIN_BREITE), LOCK_EX);
        }
        return $name;
    }

    public static function pfad(string $name, bool $klein = false): ?string
    {
        if (!preg_match(self::NAME_MUSTER, $name)) {
            return null;
        }
        $pfad = self::wurzel() . '/' . ($klein ? self::kleinName($name) : $name);
        if ($klein && !is_file($pfad)) {
            $pfad = self::wurzel() . '/' . $name;
        }
        return is_file($pfad) ? $pfad : null;
    }

    /** Datei entfernen, wenn keine Anzeige sie mehr nutzt */
    public static function aufraeumen(string $name): void
    {
        if (!preg_match(self::NAME_MUSTER, $name) || \nexus\modules\marktplatz\models\Bild::find()->where(['datei' => $name])->exists()) {
            return;
        }
        @unlink(self::wurzel() . '/' . $name);
        @unlink(self::wurzel() . '/' . self::kleinName($name));
    }

    private static function kleinName(string $name): string
    {
        return preg_replace('/\.(\w+)$/', '.k.$1', $name);
    }

    private static function verkleinern(string $bytes, string $endung, int $max): string
    {
        if ($endung === 'gif' || !function_exists('imagecreatefromstring')) {
            return $bytes;
        }
        $info = @getimagesizefromstring($bytes);
        $gedreht = $endung === 'jpg' && self::drehung($bytes) !== 0;
        if ($info === false || ((int)$info[0] <= $max && !$gedreht)) {
            return $bytes;
        }
        $bild = @imagecreatefromstring($bytes);
        if ($bild === false) {
            return $bytes;
        }
        if ($gedreht && ($neu = imagerotate($bild, self::drehung($bytes), 0)) !== false) {
            $bild = $neu;
        }
        [$breite, $hoehe] = [imagesx($bild), imagesy($bild)];
        $klein = $breite <= $max ? $bild : imagescale($bild, $max, (int)round($hoehe * $max / $breite), IMG_BICUBIC);
        if ($klein === false) {
            return $bytes;
        }
        if ($endung === 'png' || $endung === 'webp') {
            imagealphablending($klein, false);
            imagesavealpha($klein, true);
        }
        ob_start();
        $ok = match ($endung) {
            'png' => imagepng($klein, null, 6),
            'webp' => imagewebp($klein, null, 82),
            default => imagejpeg($klein, null, 82),
        };
        $neu = (string)ob_get_clean();
        return $ok && $neu !== '' ? $neu : $bytes;
    }

    /** Handyfotos stehen oft nur per EXIF-Angabe aufrecht -- beim Verkleinern ginge die Angabe verloren */
    private static function drehung(string $bytes): int
    {
        if (!function_exists('exif_read_data')) {
            return 0;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        return [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
    }
}
