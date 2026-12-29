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

            return $request->ajax() ? response()->json(['erreur' => 'Votre groupe ne peut pas créer de ticket.'], 403) : redirect('dashboard')->with('fails', 'Votre groupe ne peut pas créer de ticket.');
        });
    }

    public function index(Request $request)
    {
        $rubriques = Help_topic::where('status', 1)->orderBy('topic')->pluck('topic', 'id');
        $rubrique = DB::table('settings_ticket')->value('help_topic');
        $ia_texte = AssistantIa::fournisseur();
        $ia_audio = AssistantIa::fournisseur('audio');
        $manque = array_unique(array_merge(AssistantIa::cleEnregistree(AssistantIa::choisi('audio')) ? [] : [$ia_audio], AssistantIa::cleEnregistree() ? [] : [$ia_texte]));
        $pret = !$manque;
        $client = TicketAudio::client(old('client_id', $request->query('client')));

        return view('themes.default1.agent.helpdesk.ticket.audio', compact('rubriques', 'rubrique', 'pret', 'manque', 'ia_texte', 'ia_audio', 'client'));
    }

    /** Reçoit un morceau WAV dans le corps de la demande et renvoie son texte. */
    public function transcrire(Request $request)
    {
        $wav = $request->getContent();
        if (strlen($wav) < 100 || strlen($wav) > self::TAILLE || substr($wav, 0, 4) !== 'RIFF' || substr($wav, 8, 4) !== 'WAVE') {
            return response()->json(['erreur' => "L'enregistrement reçu est vide ou illisible."], 422);
        }

        return $this->essayer(function () use ($wav) {
            return ['texte' => AssistantIa::transcrire($wav)];
        });
    }

    public function analyser(Request $request)
    {
        $texte = trim(is_string($request->input('transcription')) ? $request->input('transcription') : '');
        if ($texte === '') {
            return response()->json(['erreur' => "Aucune parole n'a été reconnue dans l'enregistrement."], 422);
        }
        if (mb_strlen($texte) > 100000) {
            return response()->json(['erreur' => 'La transcription est trop longue pour être analysée.'], 422);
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
            'heures'        => 'nullable|integer|min:0|max:24',
            'minutes'       => 'nullable|integer|min:0|max:999',
            'type'          => 'required|in:auto,'.implode(',', array_keys(TempsPasse::TYPES)),
        ], [
            'client_id.*'          => 'Choisissez le client dans la liste.',
            'sujet.*'              => 'Le sujet est obligatoire, en 150 caractères au plus.',
            'probleme.*'           => 'Décrivez le problème, en 20 000 caractères au plus.',
            'solution.required_if' => 'Indiquez la solution, ou décochez « Problème résolu ».',
            'rubrique.*'           => "Choisissez une rubrique d'aide.",
            'heures.*'             => 'La durée doit être écrite en heures et minutes entières.',
            'minutes.*'            => 'La durée doit être écrite en heures et minutes entières.',
            'type.*'               => 'Choisissez comment compter ce temps.',
        ]);
        $refus = function ($message) {
            return redirect()->back()->withInput()->with('fails', $message);
        };
        $client = TicketAudio::client($donnees['client_id']) ? User::find($donnees['client_id']) : null;
        if (!$client) {
            return $refus('Ce client est introuvable : choisissez-le de nouveau dans la liste.');
        }
        $rubrique = Help_topic::where('status', 1)->where('id', $donnees['rubrique'])->first();
        if (!$rubrique) {
            return $refus("Cette rubrique d'aide n'est plus active.");
        }
        $minutes = (int) ($donnees['heures'] ?? 0) * 60 + (int) ($donnees['minutes'] ?? 0);
        if ($minutes > 1440) {
            return $refus('Le temps passé ne peut pas dépasser 24 heures.');
        }
        $organisation = TempsPasse::organisation($client->id);
        $type = $donnees['type'];
        if ($type == 'auto') {
            $type = TempsPasse::solde($organisation) === null ? 'facturer' : 'credit';
        }
        if ($minutes && $type == 'credit' && !$organisation) {
            return $refus("Ce client n'est rattaché à aucune organisation : son temps ne peut pas être décompté d'un crédit.");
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
            $numero = $tickets->create_user($client->email, $client->first_name.'%$%'.$client->last_name, $sujet, $probleme, null, null, null, $rubrique->id, $sla, $priorite, $source, null, $rubrique->department, $affecte, [], $prevenir ? 0 : 1, 1)[0];
        } else {
            $numero = $tickets->createTicket($client->id, $sujet, $probleme, $rubrique->id, $sla, $priorite, $source, null, $rubrique->department, $affecte, null, 1);
        }
        $ticket = Tickets::where('ticket_number', $numero)->first();
        if (!$ticket) {
            return $refus("Le ticket n'a pas pu être créé. Réessayez.");
        }

        DB::transaction(function () use ($donnees, $ticket, $moi, $resolu, $request, $minutes, $type) {
            $note = '';
            foreach (['echanges' => 'Déroulé'] + ($resolu ? [] : ['solution' => 'Pistes et actions']) + ($request->input('garder') == '1' ? ['transcription' => 'Transcription'] : []) as $champ => $titre) {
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

        $message = 'Ticket '.$numero.($resolu ? ' créé et fermé.' : ' créé.');

        return VisibiliteTickets::voit($moi, $ticket->id)
            ? redirect()->route('ticket.thread', $ticket->id)->with('success', $message)
            : redirect()->route('ticket.audio')->with('success', $message.' Il est dans un département que vous ne voyez pas.');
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
