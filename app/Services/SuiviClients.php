<?php

namespace App\Services;

use App\Http\Controllers\Common\PhpMailController;
use App\Model\helpdesk\Ticket\Ticket_Thread;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Suivi automatique des clients : relance de ceux qui ne répondent plus et alerte quand un crédit temps est bas.
 * Rien ne part tant qu'un administrateur n'a pas activé chaque fonction. Lancé par la commande suivi:clients.
 */
class SuiviClients
{
    const TABLE = 'suivi_settings';
    const MAX_PAR_PASSAGE = 20;

    const DEFAUTS = [
        'relance_active'      => '0',
        // Seules les réponses envoyées après l'activation comptent : les anciens tickets ne sont pas relancés d'un coup.
        'relance_depuis'      => '',
        'relance_delai'       => '5',
        'relance_delai2'      => '5',
        'relance_statuts'     => '1',
        // null : le département des alertes de supervision, s'il est réglé.
        'relance_exclus'      => null,
        // Vides : texte par défaut, traduit.
        'relance_message1'    => '',
        'relance_message2'    => '',
        'credit_active'       => '0',
        'credit_seuil'        => '120',
        'credit_destinataires' => '',
        'credit_client'       => '1',
        'credit_commentaires' => '0',
    ];

    private static $reglages;

    public static function lire($nom)
    {
        if (self::$reglages === null) {
            self::$reglages = DB::table(self::TABLE)->pluck('valeur', 'nom')->all();
        }

        return self::$reglages[$nom] ?? self::DEFAUTS[$nom];
    }

    public static function ecrire($nom, $valeur)
    {
        DB::table(self::TABLE)->updateOrInsert(['nom' => $nom], ['valeur' => (string) $valeur, 'updated_at' => now()]);
        self::$reglages = null;
    }

    /** Liste de nombres enregistrée sous la forme « 1,3 ». */
    private static function nombres($texte)
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $texte))));
    }

    public static function statuts()
    {
        return self::nombres(self::lire('relance_statuts'));
    }

    /** Départements jamais relancés. */
    public static function exclus()
    {
        $exclus = self::lire('relance_exclus');

        return self::nombres($exclus === null ? config('foveadesk.departement_alertes') : $exclus);
    }

    public static function message($etape)
    {
        return trim((string) self::lire('relance_message'.$etape)) ?: self::messageParDefaut($etape);
    }

    public static function messageParDefaut($etape)
    {
        return $etape == 1
            ? __('We replied to your request but have not heard back from you. Could you tell us if the problem is solved, or send us the information we asked for?')
            : __('We still have no news from you about this request. If the problem is solved, you have nothing to do and we may close it. Otherwise, simply reply to this email and we will continue.');
    }

    /** Tickets dont le dernier message échangé est une réponse du support, restée sans suite. */
    private static function silencieux()
    {
        $echanges = DB::table('ticket_thread')->where('is_internal', 0)->groupBy('ticket_id')
            ->selectRaw('ticket_id, min(id) as premier, max(id) as dernier');
        $sans = function ($champ) {
            return function ($q) use ($champ) {
                $q->whereNull($champ)->orWhere($champ, '!=', 1);
            };
        };

        return DB::table('tickets')
            ->joinSub($echanges, 'echanges', 'echanges.ticket_id', '=', 'tickets.id')
            ->join('ticket_thread as reponse', 'reponse.id', '=', 'echanges.dernier')
            ->join('users', 'users.id', '=', 'tickets.user_id')
            ->where('reponse.poster', 'support')
            // Un ticket ouvert par le support lui-même n'attend pas forcément le client.
            ->whereColumn('echanges.dernier', '>', 'echanges.premier')
            ->where('reponse.created_at', '>=', self::lire('relance_depuis') ?: '9999-12-31')
            ->whereIn('tickets.status', self::statuts())
            ->whereNotIn('tickets.dept_id', self::exclus())
            ->where('users.role', 'user')->where($sans('users.ban'))->where($sans('users.is_delete'))
            ->where('users.email', 'like', '%@%')
            ->select('tickets.id', 'tickets.ticket_number', 'tickets.dept_id', 'tickets.assigned_to', 'echanges.premier', 'reponse.id as thread_id',
                'reponse.user_id as auteur', 'reponse.created_at as repondu', 'users.email', 'users.first_name', 'users.last_name', 'users.user_name');
    }

    public static function nom($client)
    {
        return trim($client->first_name.' '.$client->last_name) ?: (string) $client->user_name;
    }

    /** Relances à venir, de la plus proche à la plus lointaine ; chaque ligne porte « etape » et « prevue ». */
    public static function aVenir($ticket = null)
    {
        if (self::lire('relance_active') !== '1') {
            return collect();
        }
        $lignes = self::silencieux()->when($ticket, function ($q) use ($ticket) {
            $q->where('tickets.id', $ticket);
        })->get();
        $faites = DB::table('relances_tickets')->whereIn('ticket_id', $lignes->pluck('id'))->get()->groupBy('ticket_id');

        return $lignes->filter(function ($ligne) use ($faites) {
            $du_ticket = $faites->get($ligne->id, collect());
            $envois = $du_ticket->where('thread_id', $ligne->thread_id)->keyBy('etape');
            if ($du_ticket->contains('etape', 0) || $envois->has(2)) {
                return false;
            }
            $ligne->etape = $envois->has(1) ? 2 : 1;
            $ligne->prevue = Carbon::parse($ligne->etape == 1 ? $ligne->repondu : $envois[1]->created_at)
                ->addDays((int) self::lire($ligne->etape == 1 ? 'relance_delai' : 'relance_delai2'));

            return true;
        })->sortBy('prevue')->values();
    }

    public static function arretee($ticket)
    {
        return DB::table('relances_tickets')->where('ticket_id', $ticket)->where('etape', 0)->exists();
    }

    /** Arrête ou reprend les relances d'un ticket. */
    public static function arreter($ticket, $arret)
    {
        $cle = ['ticket_id' => $ticket, 'thread_id' => 0, 'etape' => 0];
        if ($arret) {
            DB::table('relances_tickets')->insertOrIgnore($cle + ['created_at' => now()]);
        } else {
            DB::table('relances_tickets')->where($cle)->delete();
        }
    }

    /** Envoie les relances arrivées à échéance. Renvoie leur nombre. */
    public static function relancer()
    {
        $envoyees = 0;
        foreach (self::aVenir()->filter(function ($ligne) {
            return $ligne->prevue <= now();
        })->take(self::MAX_PAR_PASSAGE) as $ligne) {
            $cle = ['ticket_id' => $ligne->id, 'thread_id' => $ligne->thread_id, 'etape' => $ligne->etape];
            // Notée avant l'envoi : un client ne reçoit jamais deux fois la même relance.
            if (!DB::table('relances_tickets')->insertOrIgnore($cle + ['created_at' => now()])) {
                continue;
            }

            try {
                self::envoyerRelance($ligne->etape, $ligne->email, self::nom($ligne), $ligne->ticket_number,
                    (string) DB::table('ticket_thread')->where('id', $ligne->premier)->value('title'), LienTicket::url($ligne->id), $ligne->dept_id);
            } catch (\Throwable $e) {
                DB::table('relances_tickets')->where($cle)->delete();
                Log::error('Relance du ticket '.$ligne->id.' non envoyee : '.$e->getMessage());
                continue;
            }
            $envoyees++;

            try {
                $note = new Ticket_Thread();
                $note->ticket_id = $ligne->id;
                $note->user_id = $ligne->assigned_to ?: $ligne->auteur;
                $note->is_internal = 1;
                $note->body = e($ligne->etape == 1
                    ? __('Automatic reminder sent to the customer, who has not replied.')
                    : __('Second automatic reminder sent to the customer, with a proposal to close the ticket. Without news, you can close it.'));
                $note->save();
            } catch (\Throwable $e) {
                Log::error('Relance du ticket '.$ligne->id.' envoyee mais non notee : '.$e->getMessage());
            }
        }

        return $envoyees;
    }

    public static function envoyerRelance($etape, $email, $nom, $numero, $sujet, $lien, $departement = null)
    {
        self::envoyer($departement, $email, $nom, __($etape == 1 ? 'We are waiting for your reply' : 'Can we close your request?').' [#'.$numero.']', [
            'titre'       => __($etape == 1 ? 'We are waiting for your reply' : 'Can we close your request?'),
            'paragraphes' => array_merge([__('Hello :name,', ['name' => $nom])], preg_split('/\R+/', self::message($etape))),
            'details'     => array_filter([__('Request') => trim($sujet), __('Number') => $numero]),
            'lien'        => $lien,
            'bouton'      => __('View my request'),
            'pied'        => __('You can reply directly to this email.'),
        ]);
    }

    /** Prévient les destinataires réglés quand un crédit devient bas, puis quand il est épuisé. Renvoie le nombre de clients signalés. */
    public static function alerterCredits()
    {
        $destinataires = self::destinataires(self::lire('credit_destinataires'));
        if (self::lire('credit_active') !== '1' || !$destinataires) {
            return 0;
        }
        $soldes = TempsPasse::soldes();
        $noms = DB::table('organization')->whereIn('id', array_keys($soldes))->pluck('name', 'id');
        $connus = DB::table('credits_alertes')->pluck('niveau', 'org_id');
        $nouveaux = [];
        foreach ($noms as $id => $nom) {
            $niveau = $soldes[$id] <= 0 ? 2 : ($soldes[$id] < TempsPasse::seuil() ? 1 : 0);
            $connu = (int) ($connus[$id] ?? 0);
            if ($niveau > $connu) {
                $nouveaux[$id] = $niveau;
            } elseif ($niveau < $connu) {
                // Crédit rechargé : une prochaine baisse sera de nouveau signalée.
                self::noterNiveau($id, $niveau);
            }
        }
        if (!$nouveaux) {
            return 0;
        }
        $details = [];
        foreach ($nouveaux as $id => $niveau) {
            $details[$noms[$id]] = TempsPasse::duree($soldes[$id]).' ('.__($niveau == 2 ? 'credit used up' : 'low credit').')';
        }
        $partis = 0;
        foreach ($destinataires as $email) {
            try {
                self::envoyer(null, $email, $email, __('Low time credit: :customers', ['customers' => mb_strimwidth(implode(', ', array_keys($details)), 0, 120, '…')]), [
                    'titre'       => __('Low time credit'),
                    'paragraphes' => [__('These customers have less than :duration of time credit left:', ['duration' => TempsPasse::duree(TempsPasse::seuil())])],
                    'details'     => $details,
                    'lien'        => count($nouveaux) == 1 ? route('temps.client', key($nouveaux)) : route('report.temps'),
                    'bouton'      => __('View the time credit'),
                    'pied'        => __('A new alert is sent if the credit runs out, or if it becomes low again after a top-up.'),
                ]);
                $partis++;
            } catch (\Throwable $e) {
                Log::error('Alerte de credit temps non envoyee : '.$e->getMessage());
            }
        }
        if (!$partis) {
            return 0;
        }
        foreach ($nouveaux as $id => $niveau) {
            self::noterNiveau($id, $niveau);
        }

        return count($nouveaux);
    }

    private static function noterNiveau($organisation, $niveau)
    {
        if ($niveau) {
            DB::table('credits_alertes')->updateOrInsert(['org_id' => $organisation], ['niveau' => $niveau, 'updated_at' => now()]);
        } else {
            DB::table('credits_alertes')->where('org_id', $organisation)->delete();
        }
    }

    /** Adresses valables d'un texte séparé par des virgules, points-virgules ou retours à la ligne. */
    public static function destinataires($texte)
    {
        return array_values(array_unique(array_filter(preg_split('/[\s,;]+/', (string) $texte), function ($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL);
        })));
    }

    private static function envoyer($departement, $email, $nom, $sujet, $contenu)
    {
        $mailer = app(PhpMailController::class);
        $mailer->sendEmail($mailer->mailfrom('0', $departement), ['email' => $email, 'name' => $nom], [
            'subject' => $sujet,
            'body'    => view('emails.suivi', $contenu)->render(),
        ]);
    }

    /** Crédit temps à montrer à ce client : son organisation et son solde, ou null s'il n'y a rien à montrer. */
    public static function creditDuClient($client)
    {
        if (!$client || $client->role != 'user' || self::lire('credit_client') !== '1') {
            return null;
        }
        $id = TempsPasse::organisation($client->id);
        // Sans crédit acheté, un temps décompté par erreur donnerait un solde négatif sans explication.
        if (!$id || !DB::table('credits_temps')->where('org_id', $id)->exists()) {
            return null;
        }
        $organisation = DB::table('organization')->where('id', $id)->first(['id', 'name', 'head']);
        $organisation->solde = TempsPasse::solde($id);

        return $organisation;
    }
}
