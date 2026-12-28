<?php

namespace App\Http\Controllers\Agent\helpdesk;

//  controllers
use App\Http\Controllers\Common\PhpMailController;
//  Model
use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Agent\Teams;
use App\Model\helpdesk\Settings\Company;
use App\Model\helpdesk\Settings\Email;
use App\Model\helpdesk\Utility\Log_notification;
use App\User;
use View;

// classes

/**
 * NotificationController
 * This controller is used to send daily notifications.
 *
 * @author      Ladybird <info@ladybirdweb.com>
 */
class NotificationController extends Controller
{
    public function __construct(PhpMailController $PhpMailController)
    {
        $this->PhpMailController = $PhpMailController;
    }

    /**
     *  This function is for sending daily report/notification about the system.
     * */
    public function send_notification()
    {
        //        dd('sdckjdsc');
        //fetching email settings
        $email = Email::where('id', '=', '1')->first();
        //dd('yes');
        $send = 0;
        $date = [0];
        // dd($date);
        // checking if the daily notification is enabled or not
        if ($email->notification_cron == 1) {
            // checking if current date is equal to the last entered daily notification log
            $notification = Log_notification::where('log', '=', 'NOT-1')->orderBy('id', 'DESC')->first();
            if ($notification) {
                $date = explode(' ', $notification->created_at);
            }
            // if (date('Y-m-d') !== $date[0]) {
            // creating a daily notification log

            $company = $this->company();
            // Send notification details to admin
            $send += $this->send_notification_to_admin($company);
            // Send notification details to team lead
            //$send += $this->send_notification_to_team_lead($company);
            // Send notification details to manager of a department
            $send += $this->send_notification_to_manager($company);
            // Send notification details to all the agents
            //$send += $this->send_notification_to_agent($company);
            //}
            Log_notification::create(['log' => 'NOT-1']);
        }

        return $send;
    }

    /**
     *  Admin Notification/Report.
     *
     *  @param company
     *
     * @return mail
     * */
    public function send_notification_to_admin($company)
    {
        $sent = 0;
        foreach (User::where('role', '=', 'admin')->get() as $user) {
            $sent += $this->sendReport($user, 'emails.notifications.admin', __('Daily Report Notification'), ['company' => $company]);
        }

        return $sent;
    }

    /**
     *  Department Manager Notification/Report.
     *
     * @return mail
     * */
    public function send_notification_to_manager($company)
    {
        $sent = 0;
        foreach (Department::whereNotNull('manager')->get() as $dept) {
            $user = User::find($dept->manager);
            // un administrateur recoit deja le rapport complet, tous departements compris
            if (!$user || $user->role == 'admin') {
                continue;
            }
            $sent += $this->sendReport($user, 'emails.notifications.manager', __('Daily Report Manager'), ['company' => $company, 'dept' => $dept, 'dept_id' => $dept->id]);
        }

        return $sent;
    }

    /**
     *  Envoie un rapport a une personne. Un echec est note au journal et n'empeche pas les envois suivants.
     *
     * @return int 1 si le rapport est parti, sinon 0
     * */
    private function sendReport($user, $view, $subject, $data)
    {
        if (!$user->email || $user->active != 1 || $user->ban == 1 || $user->is_delete == 1) {
            return 0;
        }

        try {
            $name = trim($user->first_name.' '.$user->last_name);
            $contents = \App\Services\Charte::mail(View::make($view, $data + ['name' => $name])->render());
            $this->PhpMailController->sendEmail(
                $this->PhpMailController->mailfrom('1', '0'),
                ['name' => $name, 'email' => $user->email],
                ['subject' => $subject, 'scenario' => null, 'body' => $contents]
            );

            return 1;
        } catch (\Throwable $e) {
            \Log::error('Rapport quotidien non envoye (utilisateur '.$user->id.') : '.$e->getMessage());

            return 0;
        }
    }

    /**
     *  Team Lead Notification/Report.
     *
     * @return mail
     * */
    public function send_notification_to_team_lead($company)
    {
        // get all Team leads
        $teams = Teams::all();
        foreach ($teams as $team) {
            if (isset($team->team_lead)) {
                $team_name = $team->name;
                $users = User::where('id', '=', $team->team_lead)->get();
                foreach ($users as $user) {
                    // Send notification details to team lead
                    $email = $user->email;
                    $user_name = $user->first_name.' '.$user->last_name;
                    $view = View::make('emails.notifications.lead', ['company' => $company, 'name' => $user_name, 'team_id' => $team->id]);
                    $contents = $view->render();
                    $from = $this->PhpMailController->mailfrom('1', '0');
                    $to = [
                        'name'  => $user_name,
                        'email' => $email,
                    ];
                    $message = [
                        'subject'  => __('Daily Report TeamLead'),
                        'scenario' => null,
                        'body'     => $contents,
                    ];

                    return $this->PhpMailController->sendEmail($from, $to, $message);
                }
            }
        }
    }

    /**
     *  Agent Notification/Report.
     *
     * @return mail
     * */
    public function send_notification_to_agent($company)
    {
        // get all agents users
        /*$users = User::where('role', '=', 'agent')->get();
        foreach ($users as $user) {
            // Send notification details to all the agents
            $email = $user->email;
            $user_name = $user->first_name.' '.$user->last_name;
            $view = View::make('emails.notifications.agent', ['company' => $company, 'name' => $user_name, 'user_id' => $user->id]);
            $contents = $view->render();
            $from = $this->PhpMailController->mailfrom('1', '0');
            $to = [
                'name'  => $user_name,
                'email' => $email,
            ];
            $message = [
                'subject'  => __('Daily Report 1'),
                'scenario' => null,
                'body'     => $contents,
            ];

            return $this->PhpMailController->sendEmail($from, $to, $message);
        }*/
    }

    /**
     * Fetching company name.
     *
     * @return type variable
     */
    public function company()
    {
        // fetching comapny model
        $company = Company::Where('id', '=', '1')->first();
        // fetching company name
        if ($company->company_name == null) {
            $company = 'Support Center';
        } else {
            $company = $company->company_name;
        }

        return $company;
    }
}
