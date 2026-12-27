<?php

namespace App\Http\Controllers\Agent\helpdesk;

// models
use App\Http\Controllers\Admin\MailFetch as Fetch;
use App\Http\Controllers\Admin\MailFetchMessage;
use App\Http\Controllers\Controller;
use App\Model\helpdesk\Email\Emails;
use App\Model\helpdesk\Manage\Help_topic;
use App\Model\helpdesk\Settings\Email;
use App\Model\helpdesk\Settings\System;
use App\Model\helpdesk\Settings\Ticket;
use App\Model\helpdesk\Ticket\Ticket_attachments;
use App\Model\helpdesk\Ticket\Ticket_source;
use App\Model\helpdesk\Ticket\Ticket_Thread;
use App\Model\helpdesk\Ticket\Tickets;
// classes
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * MailController.
 *
 * @author      Ladybird <info@ladybirdweb.com>
 */
class MailController extends Controller
{
    /** Mail en cours d'enregistrement (voir processUnseen) */
    protected $recording = null;

    protected $watching = false;

    /**
     * constructor
     * Create a new controller instance.
     *
     * @param type TicketController $TicketController
     */
    public function __construct(TicketWorkflowController $TicketWorkflowController)
    {
        $this->middleware('board');
        $this->TicketWorkflowController = $TicketWorkflowController;
    }

    /**
     * Reademails.
     *
     * @return type
     */
    public function readmails(Emails $emails, Email $settings_email, System $system, Ticket $ticket)
    {
        //dd($emails);
        if ($settings_email->first()->email_fetching == 1) {
            if ($settings_email->first()->all_emails == 1) {
                $email = $emails->get();
                if ($email->count() > 0) {
                    foreach ($email as $e_mail) {
                        $this->fetch($e_mail);
                    }
                }
            }
        }
    }

    /**
     * separate reply.
     *
     * @param type $body
     *
     * @return type string
     */
    public function separate_reply($body)
    {
        $body2 = explode('---Reply above this line---', $body);
        $body3 = $body2[0];

        return $body3;
    }

    /**
     * @param object $email
     *
     * @return int
     */
    public function priority($email)
    {
        $priority = $email->priority;
        if (!$priority) {
            $priority = $this->ticketController()->getSystemDefaultPriority();
        }

        return $priority;
    }

    /**
     * get department.
     *
     * @param object $email
     *
     * @return int
     */
    public function department($email)
    {
        $department = $email->department;
        if (!$department) {
            $department = $this->ticketController()->getSystemDefaultDepartment();
        }

        return $department;
    }

    /**
     * get help topic.
     *
     * @param object $email
     *
     * @return int
     */
    public function helptopic($email)
    {
        //dd($email);
        $helptopic = $email->help_topic;
        if (!$helptopic) {
            $helptopic = $this->ticketController()->getSystemDefaultHelpTopic();
        }

        return $helptopic;
    }

    /**
     * get sla.
     *
     * @param object $email
     *
     * @return int
     */
    public function sla($email)
    {
        $helptopic = $this->helptopic($email);
        $help = Help_topic::where('id', '=', $helptopic)->first();
        if ($help) {
            $sla = $help->sla_plan;
        }
        if (!$sla) {
            $sla = $this->ticketController()->getSystemDefaultSla();
        }

        return $sla;
    }

    /**
     * get ticket controller.
     *
     * @return \App\Http\Controllers\Agent\helpdesk\TicketController
     */
    public function ticketController()
    {
        $PhpMailController = new \App\Http\Controllers\Common\PhpMailController();
        $NotificationController = new \App\Http\Controllers\Common\NotificationController();
        $controller = new TicketController($PhpMailController, $NotificationController);

        return $controller;
    }

    public function fetch($email)
    {
        if (!$email) {
            return;
        }
        // une seule releve a la fois : un mail reste "non lu" tant que son ticket n'est pas enregistre
        $lock = 'faveo_fetch_'.$email->id;
        if (DB::selectOne('select get_lock(?, 0) as l', [$lock])->l != 1) {
            \Log::warning('Releve deja en cours, passage ignore');

            return;
        }

        try {
            $server = new Fetch($email->fetching_host, $email->fetching_port, $email->fetching_protocol);
            $encryption = $email->fetching_encryption;
            if ($encryption != null || $encryption != '') {
                $server->setFlag($encryption);
            }
            $server->setFlag($email->mailbox_protocol);
            $server->setAuthentication($email->email_address, $email->password);
            $this->processUnseen($server, $email);
        } finally {
            try {
                DB::selectOne('select release_lock(?) as l', [$lock]);
            } catch (\Throwable $e) {
                // connexion perdue : MySQL a deja libere le verrou
            }
        }
    }

    /**
     * Traite chaque mail non lu separement : l'echec de l'un n'empeche pas les autres.
     */
    protected function processUnseen($server, $email)
    {
        $stream = $server->getImapStream();
        $uids = imap_search($stream, 'UNSEEN', SE_UID) ?: [];
        if (!$uids) {
            return;
        }
        $this->watchRecording();
        $validity = imap_status($stream, $server->getServerString(), SA_UIDVALIDITY)->uidvalidity ?? 0;
        $state = $this->readState();

        foreach ($uids as $uid) {
            $key = $email->id.':'.$validity.':'.$uid;
            $entry = $state[$key] ?? ['n' => 0, 't' => 0];
            if (!empty($entry['ok'])) {
                // ticket deja enregistre, seul le marquage avait echoue
                if ($this->markSeen($stream, $uid)) {
                    unset($state[$key]);
                    $this->writeState($state);
                }
                continue;
            }
            // 3 essais rapproches, puis un par heure, 10 au plus : le mail reste alors "non lu"
            if ($entry['n'] >= 10 || ($entry['n'] >= 3 && time() - $entry['t'] < 3600)) {
                continue;
            }
            $state[$key] = $entry = ['n' => $entry['n'] + 1, 't' => time()];
            $this->writeState($state);

            $level = DB::transactionLevel();
            $this->recording = ['level' => $level, 'thread' => null, 'done' => function () use (&$state, $key, $stream, $uid) {
                $state[$key]['ok'] = 1;
                $this->writeState($state);
                if ($this->markSeen($stream, $uid)) {
                    unset($state[$key]);
                    $this->writeState($state);
                }
            }];

            try {
                $this->getMessageContent(new MailFetchMessage($uid, $server), $email, $server);
                if (!$this->recording['thread']) {
                    // mail refuse par une regle : rien a enregistrer, il ne doit pas revenir
                    ($this->recording['done'])();
                }
            } catch (\Throwable $e) {
                if (DB::transactionLevel() > $level) {
                    DB::rollBack($level);
                }
                if ($this->recording['thread']) {
                    \Log::error('Mail enregistre mais traitement incomplet (pieces jointes ou notifications a verifier)', ['uid' => $uid, 'message' => $this->recording['thread'], 'erreur' => $e->getMessage()]);
                } else {
                    \Log::error('Mail non enregistre, il reste non lu', ['uid' => $uid, 'essai' => $entry['n'].'/10', 'erreur' => $e->getMessage(), 'ou' => basename($e->getFile()).':'.$e->getLine()]);
                    $this->alertFailure($stream, $uid, $email, $entry['n'], $e->getMessage());
                }
                if (!imap_ping($stream)) {
                    break;
                }
            } finally {
                $this->recording = null;
            }
        }
    }

    /**
     * Regroupe la creation du ticket et de son message, et signale l'instant ou ils sont enregistres.
     */
    protected function watchRecording()
    {
        if ($this->watching) {
            return;
        }
        $this->watching = true;
        \Event::listen(\App\Events\ClientTicketFormPost::class, function () {
            if ($this->recording && !$this->recording['thread'] && DB::transactionLevel() == $this->recording['level']) {
                DB::beginTransaction();
            }
        });
        Ticket_Thread::created(function ($thread) {
            if ($this->recording && !$this->recording['thread'] && $thread->poster == 'client') {
                while (DB::transactionLevel() > $this->recording['level']) {
                    DB::commit();
                }
                $this->recording['thread'] = $thread->id;
                ($this->recording['done'])();
            }
        });
    }

    /**
     * Previent l'equipe qu'un mail n'a pas pu etre enregistre. Un echec d'envoi est seulement journalise.
     */
    protected function alertFailure($stream, $uid, $email, $attempt, $error)
    {
        try {
            $overview = imap_fetch_overview($stream, (string) $uid, FT_UID)[0] ?? null;
            $decode = function ($text) {
                $out = '';
                foreach (imap_mime_header_decode((string) $text) ?: [] as $part) {
                    $out .= MailFetchMessage::toUtf8($part->text, $part->charset === 'default' ? '' : $part->charset);
                }

                return trim(preg_replace('/\s+/u', ' ', $out));
            };
            $from = $decode($overview->from ?? '') ?: 'inconnu';
            $subject = $decode($overview->subject ?? '') ?: '(sans sujet)';
            // une alerte revenue dans la boite ne doit pas en declencher une autre
            if (stripos($from, $email->email_address) !== false || str_contains($subject, '[Faveo] Mail non enregistré')) {
                return;
            }
            if ($attempt >= 10) {
                $next = 'Dernier essai : FoveaDesk ne réessaiera plus. Le mail reste non lu dans la boîte, il faut créer le ticket à la main.';
            } else {
                $next = 'Le mail reste non lu dans la boîte. FoveaDesk réessaiera '.($attempt < 3 ? 'à la prochaine relève.' : 'dans une heure environ.');
            }
            $lines = [
                'Un mail reçu sur '.$email->email_address.' n\'a pas pu être enregistré dans un ticket.',
                '',
                'Expéditeur : '.$from,
                'Sujet : '.$subject,
                'Reçu le : '.(isset($overview->udate) ? \Carbon\Carbon::createFromTimestamp($overview->udate, 'Europe/Paris')->format('d/m/Y à H:i') : 'inconnu'),
                'Essai : '.$attempt.' sur 10',
                'Erreur : '.mb_substr(mb_scrub($error, 'UTF-8'), 0, 500),
                '',
                $next,
            ];
            if (!config('foveadesk.mail_alertes')) {
                return;
            }
            $mailer = app(\App\Http\Controllers\Common\PhpMailController::class);
            $mailer->sendEmail($email->id, ['email' => config('foveadesk.mail_alertes'), 'name' => config('foveadesk.mail_alertes')], [
                'subject' => '[FoveaDesk] Mail non enregistré (essai '.$attempt.'/10) : '.mb_substr($subject, 0, 100),
                'body'    => implode('<br>', array_map(fn ($line) => e($line), $lines)),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Alerte de releve non envoyee: '.$e->getMessage());
        }
    }

    protected function markSeen($stream, $uid)
    {
        try {
            imap_setflag_full($stream, (string) $uid, '\\Seen', ST_UID);
            $overview = imap_fetch_overview($stream, (string) $uid, FT_UID);

            return !empty($overview[0]->seen);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function readState()
    {
        $state = is_file($this->stateFile()) ? json_decode((string) file_get_contents($this->stateFile()), true) : [];

        return array_filter($state ?: [], fn ($entry) => ($entry['t'] ?? 0) > time() - 90 * 86400);
    }

    protected function writeState(array $state)
    {
        try {
            $file = $this->stateFile();
            file_put_contents($file.'.tmp', json_encode($state));
            rename($file.'.tmp', $file);
        } catch (\Throwable $e) {
            \Log::error('Suivi de la releve non enregistre: '.$e->getMessage());
        }
    }

    protected function stateFile()
    {
        return storage_path('app/releve-mails.json');
    }

    public function getMessageContent($message, $email, $server)
    {
        $body = $message->getMessageBody(true);
        if (!$body) {
            $body = $message->getMessageBody();
        }
        $body = $this->separateReply($body);
        $subject = $message->getSubject();
        $address = $message->getAddresses('reply-to');
        if (!$address) {
            $address = $message->getAddresses('from');
        }
        $collaborators = $this->collaburators($message, $email);
        $attachments = (!$message->getAttachments()) ? [] : $message->getAttachments();
        //dd(['body' => $body, 'subject' => $subject, 'address' => $address, 'cc' => $collaborator, 'attachments' => $attachments]);
        // workflow() enregistre deja le fil et les pieces jointes
        $result = $this->workflow($address, $subject, $body, $collaborators, $attachments, $email);
        if (!is_array($result)) {
            throw new \RuntimeException('Aucun ticket cree');
        }
        if (!empty($result[1])) {
            $this->moveToProcessed($message, $server);
        }
    }

    /**
     * Range un mail traite dans INBOX/Processed. Un echec est journalise sans bloquer la releve.
     */
    protected function moveToProcessed($message, $server)
    {
        try {
            $stream = $server->getImapStream();
            // ne pas purger les mails marques "supprimes" par un autre logiciel de messagerie
            $others = imap_search($stream, 'DELETED', SE_UID);
            if (!imap_mail_move($stream, (string) $message->getUid(), 'INBOX/Processed', CP_UID)) {
                throw new \RuntimeException((string) imap_last_error());
            }
            if (!$others) {
                imap_expunge($stream);
            }
        } catch (\Throwable $e) {
            \Log::error('Failed to move email: '.$e->getMessage());
        }
    }

    public function workflow($address, $subject, $body, $collaborator, $attachments, $email)
    {
        $fromaddress = checkArray('address', $address[0]);
        $fromname = checkArray('name', $address[0]);
        $helptopic = $this->helptopic($email);
        $sla = $this->sla($email);
        $priority = $this->priority($email);
        $ticket_source = Ticket_source::where('name', '=', 'email')->first();
        $source = $ticket_source->id;
        $dept = $this->department($email);
        $get_helptopic = Help_topic::where('id', '=', $helptopic)->first();
        $assign = $get_helptopic->auto_assign;
        $form_data = null;
        $team_assign = null;
        $ticket_status = null;
        $auto_response = $email->auto_response;
        $result = $this->TicketWorkflowController->workflow($fromaddress, $fromname, $subject, $body, $phone = '', $phonecode = '', $mobile_number = '', $helptopic, $sla, $priority, $source, $collaborator, $dept, $assign, $team_assign, $ticket_status, $form_data = [], $auto_response);
        if ($result[1] == true) {
            $this->updateThread($result[0], $body, $attachments);
        }

        return $result;
    }

    public function updateThread($ticket_number, $body, $attachments)
    {
        $ticket_table = Tickets::where('ticket_number', '=', $ticket_number)->first();
        $thread_id = Ticket_Thread::where('ticket_id', '=', $ticket_table->id)->max('id');
        $thread = Ticket_Thread::where('id', '=', $thread_id)->first();
        $thread->body = $this->separate_reply($body);
        $thread->save();
        if (file_exists(app_path('/FaveoStorage/Controllers/StorageController.php'))) {
            try {
                $storage = new \App\FaveoStorage\Controllers\StorageController();
                $storage->saveAttachments($thread->id, $attachments);
            } catch (\Exception $ex) {
                loging('attachment', $ex->getMessage());
            }
        } else {
            loging('attachment', 'FaveoStorage not installed');
        }

        \Log::info('Ticket has created : ', ['id' => $thread->ticket_id]);
    }

    public function saveAttachments($thread_id, $attachments = [])
    {
        if (is_array($attachments) && count($attachments) > 0) {
            foreach ($attachments as $attachment) {
                $structure = $attachment->getStructure();
                $disposition = 'ATTACHMENT';
                if (isset($structure->disposition)) {
                    $disposition = $structure->disposition;
                }

                $filename = Str::random(16).'-'.$attachment->getFileName();
                $type = $attachment->getMimeType();
                $size = $attachment->getSize();
                $data = $attachment->getData();
                //$path = storage_path('/');
                //$attachment->saveToDirectory($path);
                $this->manageAttachment($data, $filename, $type, $size, $disposition, $thread_id);
                $this->updateBody($attachment, $thread_id, $filename);
            }
        }
    }

    public function manageAttachment($data, $filename, $type, $size, $disposition, $thread_id)
    {
        $upload = new Ticket_attachments();
        $upload->file = $data;
        $upload->thread_id = $thread_id;
        $upload->name = $filename;
        $upload->type = $type;
        $upload->size = $size;
        $upload->poster = $disposition;
        if ($data && $size && $disposition) {
            $upload->save();
        }
    }

    public function updateBody($attachment, $thread_id, $filename)
    {
        $structure = $attachment->getStructure();
        $disposition = 'ATTACHMENT';
        if (isset($structure->disposition)) {
            $disposition = $structure->disposition;
        }
        if ($disposition == 'INLINE' || $disposition == 'inline') {
            $id = str_replace('>', '', str_replace('<', '', $structure->id));
//            $filename = $attachment->getFileName();
            $threads = new Ticket_Thread();
            $thread = $threads->find($thread_id);
            $body = $thread->body;
            $body = str_replace('cid:'.$id, $filename, $body);
            $thread->body = $body;
            $thread->save();
        }
    }

    public function collaburators($message, $email)
    {
        $this_address = $email->email_address;
        $collaborator_cc = $message->getAddresses('cc');
        //dd($collaborator_cc);
        $collaborator_bcc = $message->getAddresses('bcc');
        $collaborator_to = $message->getAddresses('to');
        $cc_array = [];
        $bcc_array = [];
        $to_array = [];
        if ($collaborator_cc) {
            foreach ($collaborator_cc as $cc) {
                $name = checkArray('name', $cc);
                $address = checkArray('address', $cc);
                $cc_array[$address] = $name;
            }
        }
        if ($collaborator_bcc) {
            foreach ($collaborator_bcc as $bcc) {
                $name = checkArray('name', $bcc);
                $address = checkArray('address', $bcc);
                $bcc_array[$address] = $name;
            }
        }
        if ($collaborator_to) {
            foreach ($collaborator_to as $to) {
                $name = checkArray('name', $to);
                $address = checkArray('address', $to);
                $to_array[$address] = $name;
            }
        }
        $array = array_merge($bcc_array, $cc_array);
        $array = array_merge($array, $to_array);
        if (array_key_exists($this_address, $array)) {
            unset($array[$this_address]);
        }

        return $array;
    }

    /**
     * function to load data.
     *
     * @param type $id
     *
     * @return type file
     */
    public function get_data(Request $request)
    {
        $id = $request->input('image_id');
        $attachment = \App\Model\helpdesk\Ticket\Ticket_attachments::where('id', '=', $id)->first();
        if (mime($attachment->type) == true) {
            echo "<img src=data:$attachment->type;base64,".$attachment->file.'>';
        } else {
            $file = base64_decode($attachment->file);

            return response($file)
                            ->header('Cache-Control', 'no-cache private')
                            ->header('Content-Description', 'File Transfer')
                            ->header('Content-Type', $attachment->type)
                            ->header('Content-length', strlen($file))
                            ->header('Content-Disposition', 'attachment; filename='.$attachment->name)
                            ->header('Content-Transfer-Encoding', 'binary');
        }
    }

    /**
     * separate reply.
     *
     * @param type $body
     *
     * @return type string
     */
    public function separateReply($body)
    {
        $body2 = explode('---Reply above this line---', $body);
        if (is_array($body2) && array_key_exists(0, $body2)) {
            $body = $body2[0];
        }

        return $body;
    }
}
