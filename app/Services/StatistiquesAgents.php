<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Suivi des tickets par agent ou par département (Rapport > Statistiques par agent / par département).
 * Un ticket fermé compte pour l'agent affecté ou, à défaut, pour celui qui l'a fermé.
 * Tickets supprimés et tickets absorbés par une fusion (fermés sans date) exclus.
 */
class StatistiquesAgents
{
    public static function calculer($debut, $fin, $departement = null, $seul = null, $par = 'agent')
    {
        // $seul : identifiant ou liste d'identifiants à montrer, null pour tout
        $parDepartement = $par == 'departement';
        $de = $debut.' 00:00:00';
        $a = $fin.' 23:59:59';
        $etats = DB::table('ticket_status')->pluck('state', 'id');
        $agents = DB::table('users')->where('role', '!=', 'user')->get(['id', 'first_name', 'last_name', 'user_name', 'active', 'is_delete'])->keyBy('id');
        $groupes = $parDepartement ? DB::table('department')->get(['id', 'name'])->keyBy('id') : $agents;
        $tickets = DB::table('tickets')->when($departement, function ($q) use ($departement) {
            $q->where('dept_id', $departement);
        })->get(['id', 'assigned_to', 'team_id', 'dept_id', 'status', 'created_at', 'closed_at', 'duedate', 'reopened']);
        $clotures = DB::table('ticket_thread')->where('is_internal', 1)->where(function ($q) {
            $q->where('body', 'like', '%Resolved by%')->orWhere('body', 'like', '%Closed by%');
        })->orderBy('created_at')->get(['ticket_id', 'user_id', 'created_at'])->groupBy('ticket_id');
        $reponses = DB::table('ticket_thread')->where('poster', 'support')->where('is_internal', 0)
            ->groupBy('ticket_id')->selectRaw('ticket_id, min(created_at) as premiere')->pluck('premiere', 'ticket_id');

        $lignes = [];
        foreach ($groupes as $id => $groupe) {
            if ($parDepartement || ($groupe->active && !$groupe->is_delete)) {
                $lignes[$id] = self::vide();
            }
        }
        $total = self::vide();
        $ajouter = function ($id, $cle, $valeur = null) use (&$lignes, &$total, $groupes, $seul) {
            $id = isset($groupes[$id]) ? (int) $id : 0;
            if ($seul !== null && !in_array($id, (array) $seul)) {
                return;
            }
            $lignes[$id] = $lignes[$id] ?? self::vide();
            foreach ([&$lignes[$id], &$total] as &$ligne) {
                if (is_array($ligne[$cle])) {
                    $ligne[$cle][] = $valeur;
                } else {
                    $ligne[$cle] += $valeur ?? 1;
                }
            }
        };

        $mois = [];
        $maintenant = gmdate('Y-m-d H:i:s');
        foreach ($tickets as $ticket) {
            $etat = $etats[$ticket->status] ?? '';
            if ($etat == 'deleted') {
                continue;
            }
            $agent = $parDepartement ? $ticket->dept_id : $ticket->assigned_to;
            if ($etat == 'closed' && $ticket->closed_at) {
                [$ferme, $auteur] = self::fermeture($ticket, $clotures[$ticket->id] ?? []);
                $agent = $agent ?: $auteur;
                if ($ferme >= $de && $ferme <= $a) {
                    $ajouter($agent, 'traites');
                    $ajouter($agent, 'durees', self::heures($ticket->created_at, $ferme));
                    if (isset($reponses[$ticket->id])) {
                        $ajouter($agent, 'premieres', self::heures($ticket->created_at, $reponses[$ticket->id]));
                    }
                    // Échéance et closed_at ont toujours été notés dans la même heure : on compare les valeurs d'origine.
                    if ($ticket->duedate) {
                        $ajouter($agent, 'echeances');
                        $ajouter($agent, 'dans_les_temps', $ticket->closed_at <= $ticket->duedate ? 1 : 0);
                    }
                    $ajouter($agent, 'rouverts', $ticket->reopened > 0 ? 1 : 0);
                    $id = isset($groupes[$agent]) ? (int) $agent : 0;
                    if ($seul === null || in_array($id, (array) $seul)) {
                        $cle = substr($ferme, 0, 7);
                        $mois[$id][$cle] = ($mois[$id][$cle] ?? 0) + 1;
                    }
                }
            } elseif ($etat == 'closed') {
                continue;
            }
            if ($ticket->created_at >= $de && $ticket->created_at <= $a) {
                $ajouter($agent, 'recus');
            }
            if ($etat == 'open') {
                $ajouter($agent, 'en_cours');
                $ajouter($agent, 'sans_agent', !$ticket->assigned_to && !$ticket->team_id ? 1 : 0);
                $ajouter($agent, 'en_retard', $ticket->duedate && $ticket->duedate < $maintenant ? 1 : 0);
            }
        }
        $colonne = $parDepartement ? 'tickets.dept_id' : 'ticket_thread.user_id';
        $envoyees = DB::table('ticket_thread')->join('tickets', 'tickets.id', '=', 'ticket_thread.ticket_id')
            ->where('poster', 'support')->where('is_internal', 0)->whereBetween('ticket_thread.created_at', [$de, $a])
            ->when($departement, function ($q) use ($departement) {
                $q->where('tickets.dept_id', $departement);
            })->groupBy($colonne)->selectRaw($colonne.' as groupe, count(*) as nombre')->pluck('nombre', 'groupe');
        foreach ($envoyees as $id => $nombre) {
            $ajouter($id, 'reponses', $nombre);
        }

        $resultat = [];
        foreach ($lignes as $id => $ligne) {
            if ($seul !== null && !in_array($id, (array) $seul)) {
                continue;
            }
            if ($parDepartement) {
                $resultat[$id] = self::resumer($ligne) + ['nom' => $groupes[$id]->name ?? __('No department'), 'inactif' => false, 'mois' => $mois[$id] ?? []];
                continue;
            }
            $agent = $agents[$id] ?? null;
            $nom = $agent ? trim($agent->first_name.' '.$agent->last_name) : __('No agent');
            if ($agent && $agent->first_name == $agent->last_name) {
                $nom = $agent->first_name;
            }
            $resultat[$id] = self::resumer($ligne) + ['nom' => $nom ?: $agent->user_name, 'inactif' => $agent && (!$agent->active || $agent->is_delete), 'mois' => $mois[$id] ?? []];
        }
        uasort($resultat, function ($x, $y) {
            return [$y['traites'], $y['recus'], $x['nom']] <=> [$x['traites'], $x['recus'], $y['nom']];
        });

        return ['agents' => $resultat, 'total' => self::resumer($total)];
    }

    /** Durée lisible : 45 min, 5 h 20, 3,5 j. */
    public static function duree($heures)
    {
        if ($heures === null) {
            return '–';
        }
        $minutes = (int) round($heures * 60);
        if ($minutes < 60) {
            return $minutes.' min';
        }
        if ($minutes < 2880) {
            return intdiv($minutes, 60).' h '.str_pad($minutes % 60, 2, '0', STR_PAD_LEFT);
        }

        return __(':number d', ['number' => number_format($heures / 24, 1, ',', ' ')]);
    }

    /**
     * Date de fermeture et auteur. Jusqu'à l'automne 2026, closed_at était noté en heure universelle et le reste
     * en heure de Paris (1 à 2 h d'écart) : la note de clôture, écrite au même moment, donne l'heure juste.
     */
    private static function fermeture($ticket, $notes)
    {
        $ferme = $ticket->closed_at;
        $auteur = null;
        foreach ($notes as $note) {
            $ecart = strtotime($note->created_at) - strtotime($ticket->closed_at);
            if ($ecart >= -60 && $ecart <= 7500) {
                $ferme = $note->created_at;
                $auteur = $note->user_id;
            }
        }

        return [$ferme, $auteur];
    }

    private static function heures($debut, $fin)
    {
        return max(0, (strtotime($fin) - strtotime($debut)) / 3600);
    }

    private static function vide()
    {
        return ['traites' => 0, 'recus' => 0, 'en_cours' => 0, 'sans_agent' => 0, 'en_retard' => 0, 'reponses' => 0, 'rouverts' => 0, 'echeances' => 0, 'dans_les_temps' => 0, 'durees' => [], 'premieres' => []];
    }

    private static function resumer($ligne)
    {
        $durees = $ligne['durees'];
        sort($durees);
        $n = count($durees);
        $ligne['moyenne'] = $n ? array_sum($durees) / $n : null;
        $ligne['mediane'] = $n ? ($durees[intdiv($n - 1, 2)] + $durees[intdiv($n, 2)]) / 2 : null;
        $ligne['premiere'] = $ligne['premieres'] ? array_sum($ligne['premieres']) / count($ligne['premieres']) : null;
        $ligne['respect'] = $ligne['echeances'] ? (int) round(100 * $ligne['dans_les_temps'] / $ligne['echeances']) : null;
        unset($ligne['durees'], $ligne['premieres']);

        return $ligne;
    }
}
