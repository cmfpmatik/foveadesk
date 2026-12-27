<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;

/**
 * Liens de suivi envoyés aux clients.
 * Forme courte : check_ticket/584-<signature de 32 caractères>, bien moins fragile dans un mail que
 * l'ancien lien chiffré de 237 caractères. Les anciens liens restent acceptés.
 */
class LienTicket
{
    public static function code($ticket)
    {
        return (int) $ticket.'-'.self::signature((int) $ticket);
    }

    public static function url($ticket)
    {
        return url('check_ticket/'.self::code($ticket));
    }

    /** Numéro du ticket désigné par un lien court ou ancien, ou null si le lien n'est pas authentique. */
    public static function lire($valeur)
    {
        $valeur = (string) $valeur;
        // Tolère ce qu'une messagerie peut ajouter autour ou au milieu (espaces, retour à la ligne, ponctuation finale).
        $serre = preg_replace('/\s+/', '', $valeur);
        if (preg_match('/^(\d{1,10})-([0-9a-f]{32})(?![0-9a-z])/i', $serre, $m)) {
            return hash_equals(self::signature((int) $m[1]), strtolower($m[2])) ? (int) $m[1] : null;
        }
        $propre = preg_replace('~[^A-Za-z0-9+/=]~', '', $valeur);
        foreach (array_unique([$valeur, $propre, rtrim($propre, '=')]) as $essai) {
            try {
                $ticket = Crypt::decrypt($essai);
                if (is_scalar($ticket) && ctype_digit((string) $ticket)) {
                    return (int) $ticket;
                }
            } catch (\Exception $e) {
                // forme suivante
            }
        }

        return null;
    }

    private static function signature($ticket)
    {
        return substr(hash_hmac('sha256', 'lien-ticket|'.$ticket, (string) config('app.key')), 0, 32);
    }
}
