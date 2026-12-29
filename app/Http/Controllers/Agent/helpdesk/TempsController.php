<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent_panel\Organization;
use App\Model\helpdesk\Ticket\Tickets;
use App\Services\TempsPasse;
use App\Services\VisibiliteTickets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Temps passé sur les tickets, crédit temps des clients et rapport. */
class TempsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role.agent');
    }

    /** Ajoute une ligne de temps au ticket, ou corrige la ligne indiquée. Renvoie le bloc à jour. */
    public function enregistrer(Request $request, $id)
    {
        if (!$ticket = $this->ticket($request, $id)) {
            return response()->json(['erreur' => __('Ticket not found or not allowed.')], 404);
        }
        $ligne = null;
        if ($request->filled('ligne') && !$ligne = $this->ligne($request, $ticket, $request->input('ligne'))) {
            return response()->json(['erreur' => __('This line no longer exists or is not yours.')], 403);
        }
        [$donnees, $erreur] = $this->lire($request);
        if ($erreur) {
            return response()->json(['erreur' => $erreur], 422);
        }
        $organisation = ($ligne->org_id ?? null) ?: TempsPasse::organisation($ticket->user_id);
        $type = $request->input('type');
        if (!is_string($type) || !isset(TempsPasse::TYPES[$type])) {
            return response()->json(['erreur' => __('Choose how to count this time.')], 422);
        }
        if ($type == 'credit' && !$organisation) {
            return response()->json(['erreur' => __('This customer belongs to no organization: their time cannot be deducted from a credit.')], 422);
        }
        $donnees += ['type' => $type, 'org_id' => $organisation, 'commentaire' => $this->texte($request->input('commentaire'), 500), 'updated_at' => now()];
        if ($ligne) {
            DB::table('temps_passes')->where('id', $ligne->id)->update($donnees);
        } else {
            DB::table('temps_passes')->insert($donnees + [
                'ticket_id'     => $ticket->id,
                'ticket_numero' => $ticket->ticket_number,
                'user_id'       => $request->user()->id,
                'created_at'    => now(),
            ]);
        }

        return $this->bloc($ticket);
    }

    public function supprimer(Request $request, $id, $ligne)
    {
        $ticket = $this->ticket($request, $id);
        if (!$ticket || !$ligne = $this->ligne($request, $ticket, $ligne)) {
            return response()->json(['erreur' => __('This line no longer exists or is not yours.')], 403);
        }
        DB::table('temps_passes')->where('id', $ligne->id)->delete();

        return $this->bloc($ticket);
    }

    /** Crédit temps d'un client : solde, crédits et temps passé. */
    public function client(Request $request, $id)
    {
        if (!$client = Organization::find($id)) {
            return redirect()->route('report.temps')->with('fails', __('Customer not found.'));
        }
        $admin = $request->user()->role == 'admin';
        $solde = TempsPasse::solde($client->id);
        $credits = DB::table('credits_temps')->leftJoin('users', 'users.id', '=', 'credits_temps.user_id')
            ->where('org_id', $client->id)->orderByDesc('jour')->orderByDesc('credits_temps.id')
            ->get(['credits_temps.*', 'users.first_name', 'users.last_name', 'users.user_name']);
        $lignes = TempsPasse::lignes()->where('temps_passes.org_id', $client->id)->simplePaginate(50);
        $visibles = $admin ? null : VisibiliteTickets::restreindre(DB::table('tickets')->whereIn('tickets.id', collect($lignes->items())->pluck('ticket_id')))->pluck('tickets.id')->flip();

        return view('themes.default1.agent.helpdesk.temps.client', compact('client', 'admin', 'solde', 'credits', 'lignes', 'visibles'));
    }

    /** Ajoute un crédit, ou en retire avec le sens « retrait ». Administrateurs seulement. */
    public function crediter(Request $request, $id)
    {
        if ($request->user()->role != 'admin') {
            return redirect()->route('temps.client', $id)->with('fails', __('Only an administrator can change the time credit.'));
        }
        if (!$client = Organization::find($id)) {
            return redirect()->route('report.temps')->with('fails', __('Customer not found.'));
        }
        [$donnees, $erreur] = $this->lire($request, 60000);
        if ($erreur) {
            return redirect()->route('temps.client', $id)->withInput()->with('fails', $erreur);
        }
        if ($request->input('sens') == 'retrait') {
            $donnees['minutes'] = -$donnees['minutes'];
        }
        DB::table('credits_temps')->insert($donnees + [
            'org_id'     => $client->id,
            'user_id'    => $request->user()->id,
            'libelle'    => $this->texte($request->input('libelle'), 200),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('temps.client', $id)->with('success', __('Time credit saved.'));
    }

    public function supprimerCredit(Request $request, $id, $credit)
    {
        if ($request->user()->role != 'admin') {
            return redirect()->route('temps.client', $id)->with('fails', __('Only an administrator can change the time credit.'));
        }
        $fait = DB::table('credits_temps')->where('org_id', $id)->where('id', $credit)->delete();

        return redirect()->route('temps.client', $id)->with($fait ? 'success' : 'fails', $fait ? __('Credit line deleted.') : __('This line no longer exists.'));
    }

    /** Rapport : tout pour un administrateur, son propre temps pour un agent. */
    public function rapport(Request $request)
    {
        $jour = now('Europe/Paris')->startOfDay();
        $j = $jour->format('Y-m-d');
        $debut = $this->date($request->input('debut')) ?: $jour->copy()->subMonthNoOverflow()->format('Y-m-d');
        $fin = $this->date($request->input('fin')) ?: $j;
        if ($debut > $fin) {
            [$debut, $fin] = [$fin, $debut];
        }
        $seul = $request->user()->role == 'admin' ? null : $request->user()->id;
        $lignes = TempsPasse::lignes()->whereBetween('temps_passes.jour', [$debut, $fin])
            ->when($seul, function ($q) use ($seul) {
                $q->where('temps_passes.user_id', $seul);
            })->get();
        if ($request->input('export') == 'csv') {
            return $this->csv($lignes, $debut, $fin);
        }
        $vide = array_fill_keys(array_keys(TempsPasse::TYPES), 0) + ['total' => 0, 'tickets' => []];
        $clients = $techniciens = [];
        $total = $vide;
        foreach ($lignes as $l) {
            $c = (int) $l->org_id;
            $clients[$c] = $clients[$c] ?? $vide + ['nom' => $c ? ($l->client ?? __('Deleted customer')) : __('No organization')];
            $techniciens[$l->user_id] = $techniciens[$l->user_id] ?? $vide + ['nom' => TempsPasse::technicien($l)];
            foreach ([&$clients[$c], &$techniciens[$l->user_id], &$total] as &$groupe) {
                $groupe[$l->type] += $l->minutes;
                $groupe['total'] += $l->minutes;
                $groupe['tickets'][$l->ticket_id] = true;
            }
            unset($groupe);
        }
        $tri = function ($a, $b) {
            return $b['total'] <=> $a['total'];
        };
        uasort($clients, $tri);
        uasort($techniciens, $tri);
        $soldes = TempsPasse::soldes();
        asort($soldes);
        $noms = DB::table('organization')->whereIn('id', array_keys($soldes))->pluck('name', 'id');
        $oublis = TempsPasse::oublis($debut, $fin, $seul);
        $nombreOublis = (clone $oublis)->count();
        $oublis = $oublis->limit(100)->get();
        $prec = $jour->copy()->subMonthNoOverflow();
        $periodes = [
            __('One month')        => [$prec->format('Y-m-d'), $j],
            __('This Month')     => [$jour->format('Y-m-01'), $j],
            __('Previous month') => [$prec->format('Y-m-01'), $prec->format('Y-m-t')],
            __('3 months')         => [$jour->copy()->subMonthsNoOverflow(3)->format('Y-m-d'), $j],
            __('This year')    => [$jour->format('Y-01-01'), $j],
        ];

        return view('themes.default1.agent.helpdesk.temps.rapport', compact('debut', 'fin', 'periodes', 'clients', 'techniciens', 'total', 'soldes', 'noms', 'seul', 'oublis', 'nombreOublis'));
    }

    private function csv($lignes, $debut, $fin)
    {
        // une apostrophe évite qu'un texte commençant par = + - @ soit lu comme une formule
        $sur = function ($v) {
            return preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        };
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, [__('Date'), __('Customer'), __('Ticket'), __('Technician'), __('Minutes'), __('Hours'), __('Counted as'), __('Comment')], ';');
        foreach ($lignes as $l) {
            fputcsv($f, [
                date('d/m/Y', strtotime($l->jour)), $sur($l->client ?? ($l->org_id ? __('Deleted customer') : __('No organization'))), $sur($l->ticket_numero), $sur(TempsPasse::technicien($l)),
                $l->minutes, number_format($l->minutes / 60, 2, ',', ''), TempsPasse::types()[$l->type] ?? $l->type, $sur($l->commentaire),
            ], ';');
        }
        rewind($f);

        return response(stream_get_contents($f), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="temps-passe-'.$debut.'-'.$fin.'.csv"',
        ]);
    }

    private function bloc($ticket)
    {
        return response()->json(['html' => view('themes.default1.agent.helpdesk.temps.bloc', ['tickets' => $ticket])->render()]);
    }

    private function ticket(Request $request, $id)
    {
        $ticket = Tickets::find($id);

        return $ticket && VisibiliteTickets::voit($request->user(), $ticket->id) ? $ticket : null;
    }

    /** Un agent ne modifie que ses lignes ; un administrateur, toutes. */
    private function ligne(Request $request, $ticket, $id)
    {
        $ligne = is_scalar($id) ? DB::table('temps_passes')->where('ticket_id', $ticket->id)->where('id', $id)->first() : null;

        return $ligne && ($request->user()->role == 'admin' || $ligne->user_id == $request->user()->id) ? $ligne : null;
    }

    /** Date et durée saisies : [données, message d'erreur]. */
    private function lire(Request $request, $maximum = 1440)
    {
        $jour = $this->date($request->input('jour'));
        if (!$jour || $jour > now('Europe/Paris')->format('Y-m-d') || $jour < '2015-01-01') {
            return [null, __('The date is required and cannot be in the future.')];
        }
        $minutes = 0;
        foreach (['heures' => 60, 'minutes' => 1] as $champ => $facteur) {
            $valeur = $request->input($champ);
            $valeur = $valeur === null || $valeur === '' ? '0' : $valeur;
            if (!is_scalar($valeur) || !preg_match('/^\d{1,4}$/', (string) $valeur)) {
                return [null, __('The duration must be written in whole hours and minutes.')];
            }
            $minutes += (int) $valeur * $facteur;
        }
        if ($minutes < 1 || $minutes > $maximum) {
            return [null, __('The duration must be between 1 minute and :hours hours.', ['hours' => intdiv($maximum, 60)])];
        }

        return [compact('jour', 'minutes'), null];
    }

    private function date($valeur)
    {
        $d = is_string($valeur) ? \DateTime::createFromFormat('!Y-m-d', $valeur) : false;

        return $d && $d->format('Y-m-d') === $valeur ? $valeur : null;
    }

    private function texte($valeur, $longueur)
    {
        $valeur = is_string($valeur) ? trim($valeur) : '';

        return $valeur === '' ? null : mb_substr($valeur, 0, $longueur);
    }
}
