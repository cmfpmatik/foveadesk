<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Manage\Help_topic;
use App\Model\helpdesk\Ticket\Ticket_source;
use App\Model\helpdesk\Ticket\Tickets;
use App\Services\AssistantIa;
use App\Services\TempsPasse;
use App\Services\TicketAudio;
use App\Services\VisibiliteTickets;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ticket créé à partir d'une dictée ou d'un appel enregistré. L'enregistrement n'est jamais écrit sur le serveur. */
class TicketAudioController extends Controller
{
    /** Taille d'un morceau : environ trois minutes de son, sous la limite habituelle de 8 Mo par envoi. */
    const TAILLE = 7000000;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role.agent');
        $this->middleware(function ($request, $next) {
            $moi = $request->user();
            if ($moi->role == 'admin' || DB::table('groups')->where('id', $moi->assign_group)->where('group_status', 1)->value('can_create_ticket') == 1) {
                return $next($request);
            }

            return $request->ajax() ? response()->json(['erreur' => __('Your group cannot create tickets.')], 403) : redirect('dashboard')->with('fails', __('Your group cannot create tickets.'));
        });
    }

    public function index(Request $request)
    {
        $rubriques = Help_topic::where('status', 1)->orderBy('topic')->pluck('topic', 'id');
        $par_rubrique = Help_topic::where('status', 1)->pluck('department', 'id');
        $departements = DB::table('department')->orderBy('name')->pluck('name', 'id');
        $rubrique = DB::table('settings_ticket')->value('help_topic');
        $ia_texte = AssistantIa::fournisseur();
        $ia_audio = AssistantIa::fournisseur('audio');
        $manque = array_unique(array_merge(AssistantIa::cleEnregistree(AssistantIa::choisi('audio')) ? [] : [$ia_audio], AssistantIa::cleEnregistree() ? [] : [$ia_texte]));
        $pret = !$manque;
        $client = TicketAudio::client(old('client_id', $request->query('client')));

        return view('themes.default1.agent.helpdesk.ticket.audio', compact('rubriques', 'rubrique', 'par_rubrique', 'departements', 'pret', 'manque', 'ia_texte', 'ia_audio', 'client'));
    }

    /** Reçoit un morceau WAV dans le corps de la demande et renvoie son texte. */
    public function transcrire(Request $request)
    {
        $wav = $request->getContent();
        if (strlen($wav) < 100 || strlen($wav) > self::TAILLE || substr($wav, 0, 4) !== 'RIFF' || substr($wav, 8, 4) !== 'WAVE') {
            return response()->json(['erreur' => __('The recording received is empty or unreadable.')], 422);
        }

        return $this->essayer(function () use ($wav) {
            return ['texte' => AssistantIa::transcrire($wav)];
        });
    }

    public function analyser(Request $request)
    {
        $texte = trim(is_string($request->input('transcription')) ? $request->input('transcription') : '');
        if ($texte === '') {
            return response()->json(['erreur' => __('No speech was recognized in the recording.')], 422);
        }
        if (mb_strlen($texte) > 100000) {
            return response()->json(['erreur' => __('The transcription is too long to be analyzed.')], 422);
        }
        $appel = $request->input('mode') == 'appel';

        return $this->essayer(function () use ($texte, $appel) {
            return TicketAudio::analyser($texte, $appel);
        });
    }

    public function clients(Request $request)
    {
        $recherche = $request->query('q');

        return response()->json(TicketAudio::clients(is_string($recherche) ? $recherche : ''));
    }

    public function creer(Request $request)
    {
        $donnees = $request->validate([
            'client_id'     => 'required|integer',
            'sujet'         => 'required|string|max:150',
            'probleme'      => 'required|string|max:20000',
            'echanges'      => 'nullable|string|max:20000',
            'solution'      => 'nullable|required_if:resolu,1|string|max:20000',
            'transcription' => 'nullable|string|max:100000',
            'rubrique'      => 'required|integer',
            'departement'   => 'nullable|integer|exists:department,id',
            'heures'        => 'nullable|integer|min:0|max:24',
            'minutes'       => 'nullable|integer|min:0|max:999',
            'type'          => 'required|in:auto,'.implode(',', array_keys(TempsPasse::TYPES)),
        ], [
            'client_id.*'          => __('Choose the customer from the list.'),
            'sujet.*'              => __('The subject is required, 150 characters at most.'),
            'probleme.*'           => __('Describe the problem, 20,000 characters at most.'),
            'solution.required_if' => __('Enter the solution, or untick "Problem solved".'),
            'rubrique.*'           => __('Choose a help topic.'),
            'departement.*'        => __('This department no longer exists.'),
            'heures.*'             => __('The duration must be written in whole hours and minutes.'),
            'minutes.*'            => __('The duration must be written in whole hours and minutes.'),
            'type.*'               => __('Choose how to count this time.'),
        ]);
        $refus = function ($message) {
            return redirect()->back()->withInput()->with('fails', $message);
        };
        $client = TicketAudio::client($donnees['client_id']) ? User::find($donnees['client_id']) : null;
        if (!$client) {
            return $refus(__('This customer cannot be found: choose them again from the list.'));
        }
        $rubrique = Help_topic::where('status', 1)->where('id', $donnees['rubrique'])->first();
        if (!$rubrique) {
            return $refus(__('This help topic is no longer active.'));
        }
        $departement = ($donnees['departement'] ?? null) ?: $rubrique->department;
        $minutes = (int) ($donnees['heures'] ?? 0) * 60 + (int) ($donnees['minutes'] ?? 0);
        if ($minutes > 1440) {
            return $refus(__('The time spent cannot exceed 24 hours.'));
        }
        $organisation = TempsPasse::organisation($client->id);
        $type = $donnees['type'];
        if ($type == 'auto') {
            $type = TempsPasse::solde($organisation) === null ? 'facturer' : 'credit';
        }
        if ($minutes && $type == 'credit' && !$organisation) {
            return $refus(__('This customer belongs to no organization: their time cannot be deducted from a credit.'));
        }

        $moi = $request->user();
        $resolu = $request->input('resolu') == '1';
        $prevenir = $request->input('prevenir') == '1';
        // Un « [#numéro] » dans le sujet rattacherait le message à un autre ticket.
        $sujet = str_replace('[#', '[', trim($donnees['sujet']));
        $reglages = DB::table('settings_ticket')->first();
        $priorite = $rubrique->priority ?: $reglages->priority;
        $sla = DB::table('sla_plan')->where('id', $rubrique->sla_plan ?: $reglages->sla)->value('id') ?: DB::table('sla_plan')->orderBy('id')->value('id');
        $source = Ticket_source::where('name', 'agent')->value('id');
        $affecte = $resolu || $request->input('affecter') == '1' ? $moi->id : null;
        $tickets = app(TicketController::class);
        $probleme = TicketAudio::enHtml($donnees['probleme']);

        if (!$resolu && $client->email) {
            // Même chemin que le formulaire habituel : l'équipe est prévenue du nouveau ticket.
            $numero = $tickets->create_user($client->email, $client->first_name.'%$%'.$client->last_name, $sujet, $probleme, null, null, null, $rubrique->id, $sla, $priorite, $source, null, $departement, $affecte, [], $prevenir ? 0 : 1, 1)[0];
        } else {
            $numero = $tickets->createTicket($client->id, $sujet, $probleme, $rubrique->id, $sla, $priorite, $source, null, $departement, $affecte, null, 1);
        }
        $ticket = Tickets::where('ticket_number', $numero)->first();
        if (!$ticket) {
            return $refus(__('The ticket could not be created. Try again.'));
        }

        DB::transaction(function () use ($donnees, $ticket, $moi, $resolu, $request, $minutes, $type) {
            $note = '';
            foreach (['echanges' => __('Steps')] + ($resolu ? [] : ['solution' => __('Leads and actions')]) + ($request->input('garder') == '1' ? ['transcription' => __('Transcription')] : []) as $champ => $titre) {
                if (trim($donnees[$champ] ?? '') !== '') {
                    $note .= '<p><strong>'.$titre.'</strong></p>'.TicketAudio::enHtml($donnees[$champ]);
                }
            }
            if ($note !== '') {
                TicketAudio::message($ticket, $moi->id, $note, true);
            }
            if ($resolu) {
                TicketAudio::message($ticket, $moi->id, TicketAudio::enHtml($donnees['solution']), false);
                Tickets::where('id', $ticket->id)->update(['isanswered' => 1]);
            }
            if ($minutes) {
                TempsPasse::ajouter($ticket, $moi->id, $minutes, $type, $donnees['sujet']);
            }
        });
        if ($resolu) {
            $this->fermer($tickets, $ticket->id, $moi, $prevenir && $client->email);
        }

        $message = __($resolu ? 'Ticket :number created and closed.' : 'Ticket :number created.', ['number' => $numero]);

        return VisibiliteTickets::voit($moi, $ticket->id)
            ? redirect()->route('ticket.thread', $ticket->id)->with('success', $message)
            : redirect()->route('ticket.audio')->with('success', $message.' '.__('It is in a department you cannot see.'));
    }

    private function fermer($tickets, $id, $moi, $prevenir)
    {
        if ($prevenir) {
            $tickets->close($id, new Tickets());

            return;
        }
        $ticket = Tickets::find($id);
        $ticket->status = 3;
        $ticket->closed = 1;
        $ticket->closed_at = date('Y-m-d H:i:s');
        $ticket->save();
        TicketAudio::message($ticket, $moi->id, DB::table('ticket_status')->where('id', 3)->value('message').' '.e($moi->first_name.' '.$moi->last_name), true);
    }

    private function essayer(callable $action)
    {
        // Le délai par défaut de PHP peut être plus court que la réponse du service d'IA.
        @set_time_limit(180);

        try {
            return response()->json($action());
        } catch (\RuntimeException $e) {
            if ($e instanceof \PDOException) {
                throw $e;
            }

            return response()->json(['erreur' => $e->getMessage()], 502);
        }
    }
}
