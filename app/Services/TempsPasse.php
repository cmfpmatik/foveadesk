<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Temps passé sur les tickets et crédit temps des clients.
 * Solde d'un client = crédits ajoutés - temps décompté du crédit. Il peut devenir négatif.
 */
class TempsPasse
{
    /** Libellés à traduire : utiliser types() pour l'affichage. */
    const TYPES = [
        'credit'   => 'Deducted from time credit',
        'facturer' => 'To be invoiced',
        'inclus'   => 'Included or free',
    ];

    /** En dessous de ce solde (en minutes), le crédit est signalé comme bientôt épuisé. */
    public static function seuil()
    {
        return (int) SuiviClients::lire('credit_seuil');
    }

    /** Libellés des décomptes dans la langue de l'utilisateur. */
    public static function types()
    {
        return array_map(function ($libelle) {
            return __($libelle);
        }, self::TYPES);
    }

    public static function duree($minutes)
    {
        $m = abs((int) $minutes);
        $texte = $m < 60 ? $m.' min' : intdiv($m, 60).' h'.($m % 60 ? ' '.str_pad($m % 60, 2, '0', STR_PAD_LEFT) : '');

        return ($minutes < 0 ? '- ' : '').$texte;
    }

    /** Organisation actuelle du client, null s'il n'en a pas. */
    public static function organisation($client)
    {
        return DB::table('user_assign_organization')
            ->join('organization', 'organization.id', '=', 'user_assign_organization.org_id')
            ->where('user_assign_organization.user_id', $client)
            ->orderBy('user_assign_organization.id')->value('organization.id');
    }

    /** Soldes en minutes des clients qui ont déjà eu un mouvement de crédit : [organisation => minutes]. */
    public static function soldes($organisation = null)
    {
        $filtre = function ($q) use ($organisation) {
            $q->where('org_id', $organisation);
        };
        $soldes = array_map('intval', DB::table('credits_temps')->when($organisation, $filtre)->groupBy('org_id')
            ->selectRaw('org_id, sum(minutes) as total')->pluck('total', 'org_id')->all());
        $utilise = DB::table('temps_passes')->where('type', 'credit')->whereNotNull('org_id')->when($organisation, $filtre)
            ->groupBy('org_id')->selectRaw('org_id, sum(minutes) as total')->pluck('total', 'org_id');
        foreach ($utilise as $id => $total) {
            $soldes[$id] = ($soldes[$id] ?? 0) - (int) $total;
        }

        return $soldes;
    }

    /** Solde d'un client, null s'il n'a jamais eu de crédit temps. */
    public static function solde($organisation)
    {
        return $organisation ? (self::soldes($organisation)[$organisation] ?? null) : null;
    }

    public static function couleur($solde)
    {
        return $solde <= 0 ? 'danger' : ($solde < self::seuil() ? 'warning' : 'success');
    }

    /** Lignes de temps avec technicien, client et ticket. */
    public static function lignes()
    {
        return DB::table('temps_passes')
            ->leftJoin('users', 'users.id', '=', 'temps_passes.user_id')
            ->leftJoin('organization', 'organization.id', '=', 'temps_passes.org_id')
            ->leftJoin('tickets', 'tickets.id', '=', 'temps_passes.ticket_id')
            ->select('temps_passes.*', 'users.first_name', 'users.last_name', 'users.user_name', 'organization.name as client', 'tickets.id as ticket')
            ->orderByDesc('temps_passes.jour')->orderByDesc('temps_passes.id');
    }

    public static function technicien($ligne)
    {
        return trim($ligne->first_name.' '.$ligne->last_name) ?: ($ligne->user_name ?: __('Deleted account'));
    }

    public static function ajouter($ticket, $agent, $minutes, $type, $commentaire = null)
    {
        DB::table('temps_passes')->insert([
            'ticket_id'     => $ticket->id,
            'ticket_numero' => $ticket->ticket_number,
            'org_id'        => self::organisation($ticket->user_id),
            'user_id'       => $agent,
            'jour'          => now('Europe/Paris')->format('Y-m-d'),
            'minutes'       => $minutes,
            'type'          => $type,
            'commentaire'   => $commentaire,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    /** Le temps suit les échanges quand un ticket est fusionné dans un autre. */
    public static function fusionner($enfant, $parent)
    {
        DB::table('temps_passes')->where('ticket_id', $enfant)
            ->update(['ticket_id' => $parent, 'ticket_numero' => DB::table('tickets')->where('id', $parent)->value('ticket_number')]);
    }

    /** Tickets fermés sur la période sans aucun temps saisi (fusions exclues : fermées sans date). */
    public static function oublis($debut, $fin, $agent = null)
    {
        return DB::table('tickets')
            ->join('ticket_status', 'ticket_status.id', '=', 'tickets.status')
            ->where('ticket_status.state', 'closed')
            ->whereBetween('tickets.closed_at', [$debut.' 00:00:00', $fin.' 23:59:59'])
            ->when($agent, function ($q) use ($agent) {
                $q->where('tickets.assigned_to', $agent);
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('temps_passes')->whereColumn('temps_passes.ticket_id', 'tickets.id');
            })
            ->orderByDesc('tickets.closed_at')->select('tickets.id', 'tickets.ticket_number');
    }
}
