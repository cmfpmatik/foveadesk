<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Agent\helpdesk\MailController;
use App\Http\Controllers\Agent\helpdesk\TicketController;
use App\Services\VisibiliteTickets;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Refuse toute lecture ou action directe sur un ticket que l'utilisateur ne peut pas voir.
 * Les listes sont limitées de leur côté par VisibiliteTickets::restreindre().
 */
class AccesTickets
{
    /** Actions dont le paramètre {id} de l'adresse est un ticket, ou une liste de tickets. */
    const PAR_ADRESSE = [
        'thread', 'reply', 'updateSubject', 'InternalNote', 'assign', 'ticketEditPost', 'ticket_print', 'delete', 'close', 'resolve',
        'open', 'surrender', 'getCloseapproval', 'changeOwner', 'getMergeTickets', 'checkMergeTickets', 'getParentTickets',
        'mergeTickets', 'checkLock', 'ban',
    ];

    /** Actions réservées aux groupes qui ont le droit « modifier un ticket ». */
    const MODIFICATIONS = ['ticketEditPost', 'updateSubject', 'changeOwner', 'editTicket'];

    /** Champs de formulaire qui contiennent des tickets. */
    const CHAMPS = ['ticket_ID', 'ticket_id', 'ticketid', 't_id', 'p_id', 'select_all'];

    public function handle($request, Closure $next)
    {
        $utilisateur = Auth::user();
        if (!$utilisateur || $utilisateur->role == 'admin' || !$request->route()) {
            return $next($request);
        }
        $action = explode('@', $request->route()->getActionName());
        $classe = ltrim($action[0], '\\');
        $methode = $action[1] ?? '';
        $api = strpos($classe, 'App\Api\\') === 0;
        $valeurs = [];
        $echanges = [];
        if ($classe === TicketController::class || $api) {
            foreach (self::CHAMPS as $champ) {
                $valeurs[] = $request->input($champ);
            }
            if (!$api && in_array($methode, self::PAR_ADRESSE)) {
                $valeurs[] = $request->route('id');
            }
            if (in_array($methode, ['getMergeTickets', 'checkMergeTickets', 'getParentTickets'])) {
                $valeurs[] = $request->input('data1');
            }
            if ($api && $methode == 'ticketThreads') {
                $valeurs[] = $request->input('id');
            }
            if ($methode == 'pdfThread') {
                $echanges[] = $request->route('threadid');
            }
            if (in_array($methode, ['userremove', 'deleteCollaborator']) && is_scalar($request->input('data1'))) {
                $valeurs[] = DB::table('ticket_collaborator')->where('id', $request->input('data1'))->value('ticket_id');
            }
        } elseif ($classe === MailController::class && $methode == 'get_data') {
            $piece = $request->input('image_id');
            $echanges[] = is_scalar($piece) ? DB::table('ticket_attachment')->where('id', $piece)->value('thread_id') : null;
        } else {
            return $next($request);
        }

        $numeros = $this->numeros($valeurs);
        $permis = $numeros !== null;
        foreach ($echanges as $echange) {
            $ligne = is_scalar($echange) ? DB::table('ticket_thread')->where('id', $echange)->first(['ticket_id', 'is_internal']) : null;
            if ($ligne) {
                $numeros[] = $ligne->ticket_id;
                // Un client n'accède jamais au contenu d'une note privée.
                $permis = $permis && !($ligne->is_internal && $utilisateur->role == 'user');
            }
        }
        $message = __('You do not have access to this ticket.');
        if ($permis && (!$numeros || VisibiliteTickets::voit($utilisateur, $numeros))) {
            if (!in_array($methode, self::MODIFICATIONS) || self::peutModifier($utilisateur)) {
                return $next($request);
            }
            $message = __('Your group cannot edit tickets.');
        }

        if ($api || $request->ajax() || $request->wantsJson()) {
            return response()->json(['error' => $message, 'fails' => $message], 403);
        }

        return redirect($utilisateur->role == 'agent' ? route('inbox.ticket') : url('mytickets'))->with('fails', $message);
    }

    /** Droit de groupe « modifier un ticket », toujours acquis pour un administrateur. */
    public static function peutModifier($utilisateur)
    {
        return $utilisateur->role == 'admin' || ($utilisateur->role == 'agent'
            && DB::table('groups')->where('id', $utilisateur->assign_group)->where('group_status', 1)->value('can_edit_ticket') == 1);
    }

    /** Numéros de tickets, ou null si une valeur n'en est pas un (MySQL lirait « 12abc » comme 12). */
    private function numeros($valeurs)
    {
        $numeros = [];
        $valide = true;
        array_walk_recursive($valeurs, function ($valeur) use (&$numeros, &$valide) {
            foreach (preg_split('/[\s,]+/', (string) $valeur, -1, PREG_SPLIT_NO_EMPTY) as $morceau) {
                if (ctype_digit($morceau)) {
                    $numeros[] = (int) $morceau;
                } else {
                    $valide = false;
                }
            }
        });

        return $valide ? array_values(array_unique($numeros)) : null;
    }
}
