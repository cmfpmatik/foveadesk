<?php

namespace App\Http\Controllers\Admin\helpdesk;

use App\Http\Controllers\Controller;
use App\Services\SuiviClients;
use App\Services\TempsPasse;
use App\Services\VisibiliteTickets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Réglages des relances et des alertes de crédit (administrateurs), arrêt des relances d'un ticket (agents). */
class SuiviClientsController extends Controller
{
    public function reglages()
    {
        $reglages = [];
        foreach (array_keys(SuiviClients::DEFAUTS) as $nom) {
            $reglages[$nom] = SuiviClients::lire($nom);
        }
        $statuts = DB::table('ticket_status')->where('state', 'open')->orderBy('id')->pluck('name', 'id');
        $departements = DB::table('department')->orderBy('name')->pluck('name', 'id');
        $aVenir = SuiviClients::aVenir();

        return view('themes.default1.admin.helpdesk.settings.suivi-clients', compact('reglages', 'statuts', 'departements', 'aVenir'));
    }

    public function enregistrer(Request $request)
    {
        $jours = 'required|integer|min:1|max:90';
        $donnees = $request->validate([
            'relance_delai'        => $jours,
            'relance_delai2'       => $jours,
            'relance_statuts'      => 'required|array',
            'relance_statuts.*'    => 'integer',
            'relance_exclus'       => 'nullable|array',
            'relance_exclus.*'     => 'integer',
            'relance_message1'     => 'nullable|string|max:2000',
            'relance_message2'     => 'nullable|string|max:2000',
            'credit_heures'        => 'required|integer|min:1|max:200',
            'credit_destinataires' => 'nullable|string|max:1000',
        ], [
            'relance_delai.*'   => __('Each delay must be between 1 and 90 days.'),
            'relance_delai2.*'  => __('Each delay must be between 1 and 90 days.'),
            'relance_statuts.*' => __('Choose at least one ticket status.'),
            'credit_heures.*'   => __('The threshold must be between 1 and 200 hours.'),
            'max'               => __('One of the texts is too long.'),
        ]);
        $saisies = array_filter(preg_split('/[\s,;]+/', (string) ($donnees['credit_destinataires'] ?? '')), 'strlen');
        $adresses = SuiviClients::destinataires($donnees['credit_destinataires'] ?? '');
        if (count(array_unique($saisies)) != count($adresses) || ($request->input('credit_active') == '1' && !$adresses)) {
            return redirect()->route('suivi-clients')->withInput()->withErrors(['credit_destinataires' => __('Enter at least one valid email address for the time credit alert.')]);
        }

        $active = $request->input('relance_active') == '1';
        if ($active && SuiviClients::lire('relance_active') !== '1') {
            SuiviClients::ecrire('relance_depuis', now()->format('Y-m-d H:i:s'));
        }
        foreach (['relance_active', 'credit_active', 'credit_client', 'credit_commentaires'] as $nom) {
            SuiviClients::ecrire($nom, $request->input($nom) == '1' ? '1' : '0');
        }
        foreach (['relance_delai', 'relance_delai2'] as $nom) {
            SuiviClients::ecrire($nom, (int) $donnees[$nom]);
        }
        foreach ([1, 2] as $etape) {
            // Un texte par défaut n'est pas enregistré : il reste ainsi traduisible.
            $texte = trim(strip_tags(str_replace("\r", '', (string) ($donnees['relance_message'.$etape] ?? ''))));
            SuiviClients::ecrire('relance_message'.$etape, $texte === SuiviClients::messageParDefaut($etape) ? '' : $texte);
        }
        SuiviClients::ecrire('relance_statuts', implode(',', array_map('intval', $donnees['relance_statuts'])));
        SuiviClients::ecrire('relance_exclus', implode(',', array_map('intval', $donnees['relance_exclus'] ?? [])));
        SuiviClients::ecrire('credit_seuil', (int) $donnees['credit_heures'] * 60);
        SuiviClients::ecrire('credit_destinataires', implode(', ', $adresses));

        return redirect()->route('suivi-clients')->with('success', __('Customer follow-up settings saved.'));
    }

    /** Envoie les deux messages à l'administrateur connecté, avec un ticket fictif. */
    public function essayer(Request $request)
    {
        $moi = $request->user();

        try {
            foreach ([1, 2] as $etape) {
                SuiviClients::envoyerRelance($etape, $moi->email, SuiviClients::nom($moi), 'TEST-0000', __('Example request'), url('/'));
            }
        } catch (\Throwable $e) {
            \Log::error('Essai des relances : '.$e->getMessage());

            return redirect()->route('suivi-clients')->with('fails', __('The test could not be sent. Check the outgoing mail settings.'));
        }

        return redirect()->route('suivi-clients')->with('success', __('Both messages have been sent to :email.', ['email' => $moi->email]));
    }

    public function arreter(Request $request, $id)
    {
        if (!ctype_digit((string) $id) || !DB::table('tickets')->where('id', $id)->exists() || !VisibiliteTickets::voit($request->user(), $id)) {
            return redirect()->route('inbox.ticket')->with('fails', __('You do not have access to this ticket.'));
        }
        $arret = $request->input('arret') == '1';
        SuiviClients::arreter((int) $id, $arret);

        return redirect()->route('ticket.thread', $id)->with('success', $arret ? __('This customer will not be reminded for this ticket.') : __('Automatic reminders resumed for this ticket.'));
    }
}
