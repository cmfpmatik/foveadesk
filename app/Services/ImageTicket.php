<?php

namespace App\Services;

/**
 * Images des messages d'un ticket (signatures, captures) : la page n'en contient que l'adresse.
 * Une image identique, répétée à chaque réponse, garde la même adresse et n'est chargée qu'une fois.
 */
class ImageTicket
{
    const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

    private static $vues = [];

    /** Adresse signée de l'image, ou null si elle doit rester dans la page (SVG, fichier illisible). */
    public static function adresse($piece)
    {
        $contenu = (string) $piece->file;
        $cle = md5($contenu);
        if (!array_key_exists($cle, self::$vues)) {
            self::$vues[$cle] = self::type(base64_decode($contenu))
                ? route('image-message', ['id' => $piece->id, 'signature' => self::signature($piece->id)])
                : null;
        }

        return self::$vues[$cle];
    }

    /** Type MIME d'après le contenu, ou null si ce n'est pas une image simple. */
    public static function type($octets)
    {
        $infos = $octets ? @getimagesizefromstring($octets) : false;

        return $infos && in_array($infos[2], self::TYPES, true) ? $infos['mime'] : null;
    }

    public static function signature($id)
    {
        return substr(hash_hmac('sha256', 'image-ticket|'.(int) $id, (string) config('app.key')), 0, 32);
    }
}
