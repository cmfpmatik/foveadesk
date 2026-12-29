<?php

namespace App\Http\Controllers\Client\helpdesk;

use App\Http\Controllers\Controller;
use App\Services\SuiviClients;
use App\Services\TempsPasse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Crédit temps vu par le client : solde, crédits et temps décompté.
 * Chacun ne reconnaît que ses propres demandes ; le responsable de l'organisation voit le numéro de toutes.
 */
class CreditTempsController extends Controller
{
    public function index(Request $request)
    {
        $moi = $request->user();
        if (!$credit = SuiviClients::creditDuClient($moi)) {
            return redirect('mytickets');
        }
        $credits = DB::table('credits_temps')->where('org_id', $credit->id)->orderByDesc('jour')->orderByDesc('id')->get(['jour', 'minutes', 'libelle']);
        $lignes = TempsPasse::lignes()->addSelect('tickets.user_id as demandeur')
            ->where('temps_passes.org_id', $credit->id)->where('temps_passes.type', 'credit')->simplePaginate(25);
        $responsable = $credit->head && $credit->head == $moi->id;
        $commentaires = SuiviClients::lire('credit_commentaires') === '1';

        return view('themes.default1.client.helpdesk.credit-temps', compact('moi', 'credit', 'credits', 'lignes', 'responsable', 'commentaires'));
    }
}
