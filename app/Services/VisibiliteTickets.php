<?php

namespace App\Services;

use App\Model\helpdesk\Ticket\Tickets;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Qui voit quel ticket. Règle unique, utilisée par les listes, les compteurs et les accès directs :
 * - administrateur : tout ;
 * - agent : les départements cochés sur son groupe (à défaut, son département principal) les tickets qui lui sont affectés
 *   et ceux affectés à une équipe active dont il est membre ;
 * - client : ses tickets, ceux où il est en copie et ceux de l'organisation dont il est responsable.
 */
class VisibiliteTickets
{
    private static $parGroupe = [];

    /** Départements visibles par un agent, vide pour un client, tous pour un administrateur. */
    public static function departements($utilisateur = null)
    {
        $utilisateur = $utilisateur ?: Auth::user();
        if (!$utilisateur || !in_array($utilisateur->role, ['agent', 'admin'])) {
            return [];
        }
        if ($utilisateur->role == 'admin') {
            return DB::table('department')->pluck('id')->all();
        }
        $coches = $utilisateur->assign_group ? self::duGroupe($utilisateur->assign_group) : [];

        return $coches ?: array_filter([(int) $utilisateur->primary_dpt]);
    }

    /** Départements cochés sur un groupe. */
    public static function duGroupe($groupe)
    {
        if (!isset(self::$parGroupe[$groupe])) {
            self::$parGroupe[$groupe] = DB::table('group_assign_department')->where('group_id', $groupe)->pluck('department_id')->map('intval')->unique()->values()->all();
        }

        return self::$parGroupe[$groupe];
    }

    public static function enregistrer($groupe, $departements)
    {
        $departements = DB::table('department')->whereIn('id', array_filter((array) $departements, 'is_scalar'))->pluck('id');
        DB::transaction(function () use ($groupe, $departements) {
            DB::table('group_assign_department')->where('group_id', $groupe)->delete();
            foreach ($departements as $departement) {
                DB::table('group_assign_department')->insert(['group_id' => $groupe, 'department_id' => $departement, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        unset(self::$parGroupe[$groupe]);
    }

    /** Limite une requête portant sur la table tickets à ce que l'utilisateur peut voir. */
    public static function restreindre($requete, $utilisateur = null)
    {
        $utilisateur = $utilisateur ?: Auth::user();
        if ($utilisateur && $utilisateur->role == 'admin') {
            return $requete;
        }
        if ($utilisateur && $utilisateur->role == 'agent') {
            return $requete->where(function ($q) use ($utilisateur) {
                $q->whereIn('tickets.dept_id', self::departements($utilisateur))
                    ->orWhere('tickets.assigned_to', '=', $utilisateur->id)
                    ->orWhereIn('tickets.team_id', function ($equipes) use ($utilisateur) {
                        $equipes->select('teams.id')->from('teams')
                            ->join('team_assign_agent', 'team_assign_agent.team_id', '=', 'teams.id')
                            ->where('teams.status', 1)
                            ->where('team_assign_agent.agent_id', $utilisateur->id);
                    });
            });
        }

        return $requete->where('tickets.user_id', '=', $utilisateur ? $utilisateur->id : 0);
    }

    /** Tickets visibles par l'utilisateur connecté. */
    public static function tickets()
    {
        return self::restreindre(Tickets::query());
    }

    /** Vrai si l'utilisateur peut voir tous ces tickets. Un numéro inexistant est laissé à la page appelée. */
    public static function voit($utilisateur, $numeros)
    {
        if (!$utilisateur) {
            return false;
        }
        if ($utilisateur->role == 'admin') {
            return true;
        }
        $numeros = array_unique((array) $numeros);
        $existants = DB::table('tickets')->whereIn('id', $numeros)->pluck('id')->all();
        $visibles = self::restreindre(DB::table('tickets')->whereIn('tickets.id', $existants), $utilisateur)->pluck('tickets.id')->all();
        $reste = array_diff($existants, $visibles);
        if ($reste && $utilisateur->role == 'user') {
            $copie = DB::table('ticket_collaborator')->where('user_id', $utilisateur->id)->whereIn('ticket_id', $reste)->pluck('ticket_id')->all();
            $organisation = DB::table('tickets')
                ->join('user_assign_organization as membre', 'membre.user_id', '=', 'tickets.user_id')
                ->join('organization', 'organization.id', '=', 'membre.org_id')
                ->where('organization.head', $utilisateur->id)
                ->whereIn('tickets.id', $reste)->pluck('tickets.id')->all();
            $reste = array_diff($reste, $copie, $organisation);
        }

        return !$reste;
    }
}
