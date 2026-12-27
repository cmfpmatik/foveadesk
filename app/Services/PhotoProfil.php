<?php

namespace App\Services;

/**
 * Photos de profil : une petite version est enregistrée une fois dans public/uploads/miniatures,
 * et les pages n'en contiennent plus que l'adresse (avant : le fichier entier recopié à chaque affichage).
 */
class PhotoProfil
{
    const DOSSIER = 'uploads/miniatures';
    const LARGEUR = 240;

    private static $vues = [];

    /** Adresse à afficher, ou null si le fichier n'existe pas. */
    public static function adresse($nom)
    {
        if (!array_key_exists($nom, self::$vues)) {
            self::$vues[$nom] = self::chercher($nom);
        }

        return self::$vues[$nom];
    }

    private static function chercher($nom)
    {
        $source = public_path('uploads/profilepic/'.$nom);
        if (!is_file($source)) {
            return null;
        }
        $mini = self::DOSSIER.'/'.sha1($nom.'|'.filemtime($source).'|'.filesize($source)).'.jpg';
        if (is_file(public_path($mini)) || self::creer($source, public_path($mini))) {
            return url($mini);
        }

        return url('uploads/profilepic/'.rawurlencode($nom));
    }

    private static function creer($source, $mini)
    {
        $infos = @getimagesize($source);
        // Au-delà de 12 millions de points, l'ouverture dépasserait la mémoire permise.
        if (!$infos || $infos[0] * $infos[1] > 12000000 || !is_writable(dirname($mini))) {
            return false;
        }
        $image = @imagecreatefromstring(file_get_contents($source));
        if (!$image) {
            return false;
        }
        $exif = $infos[2] == IMAGETYPE_JPEG && function_exists('exif_read_data') ? @exif_read_data($source) : [];
        $angle = [3 => 180, 6 => 270, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;
        if ($angle) {
            $image = imagerotate($image, $angle, 0);
        }
        $l = min(self::LARGEUR, imagesx($image));
        $h = max(1, (int) round(imagesy($image) * $l / imagesx($image)));
        $petite = imagecreatetruecolor($l, $h);
        imagefill($petite, 0, 0, imagecolorallocate($petite, 255, 255, 255));
        imagecopyresampled($petite, $image, 0, 0, 0, 0, $l, $h, imagesx($image), imagesy($image));
        $essai = $mini.'.'.uniqid();
        if (!@imagejpeg($petite, $essai, 85)) {
            return false;
        }
        @chmod($essai, 0664);

        return rename($essai, $mini);
    }
}
