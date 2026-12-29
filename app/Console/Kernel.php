<?php

namespace App\Console;

use App\Console\Commands\SyncFaveoToLatestVersion;
use App\Model\MailJob\Condition;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\Inspire::class,
        \App\Console\Commands\SendReport::class,
        \App\Console\Commands\CloseWork::class,
        \App\Console\Commands\TicketFetch::class,
        \App\Console\Commands\UpdateEncryption::class,
        \App\Console\Commands\DropTables::class,
        \App\Console\Commands\Install::class,
        \App\Console\Commands\InstallDB::class,
        \App\Console\Commands\SetupTestEnv::class,
        \App\Console\Commands\SecureFaveoAPPKey::class,
        \App\Console\Commands\FixUtf8Titles::class,      
        SyncFaveoToLatestVersion::class,
        \App\Console\Commands\SuggestionsIa::class,
        \App\Console\Commands\SuiviDesClients::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param \Illuminate\Console\Scheduling\Schedule $schedule
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        if (isInstall()) {
            $this->execute($schedule, 'fetching');
            $this->execute($schedule, 'notification');
            $this->execute($schedule, 'work');
            // Suggestions IA à l'affectation d'un ticket, en arrière-plan pour ne pas retarder la relève des mails.
            $schedule->command('ia:suggestions')->everyMinute()->withoutOverlapping(10)->runInBackground();
            // Relances des clients et alertes de crédit temps, aux heures de bureau ; chaque heure, pour rattraper un passage manqué.
            $schedule->command('suivi:clients')->timezone('Europe/Paris')->hourlyAt(10)->weekdays()->between('9:00', '18:00')->withoutOverlapping(30)->runInBackground();
            if ($this->getCurrentQueue() != 'sync') {
                $schedule->command('queue:listen '.$this->getCurrentQueue().' --sleep 60')->everyMinute();
            }
        }
    }

    public function execute($schedule, $task)
    {
        $condition = new Condition();
        $command = $condition->getConditionValue($task);
        switch ($task) {
            case 'fetching':
                $this->getCondition($schedule->command('ticket:fetch'), $command);
                break;
            case 'notification':
            //    $this->getCondition($schedule->command('report:send'), $command);
	    //    break;
	        
	    //    Exécuter report:send 1x/jour à 07:00 (heure de Paris), sans chevauchement
		  $schedule->command('report:send')
		  	->dailyAt('17:00')
			->timezone('Europe/Paris')
		        ->withoutOverlapping()
		        ->onOneServer();
		  break;
	    case 'work':
                $this->getCondition($schedule->command('ticket:close'), $command);
                break;
        }
    }

    public function getCondition($schedule, $command)
    {
        $condition = $command['condition'];
        $at = $command['at'];
        switch ($condition) {
            case 'everyMinute':
                $schedule->everyMinute();
                break;
            case 'everyFiveMinutes':
                $schedule->everyFiveMinutes();
                break;
            case 'everyTenMinutes':
                $schedule->everyTenMinutes();
                break;
            case 'everyThirtyMinutes':
                $schedule->everyThirtyMinutes();
                break;
            case 'hourly':
                $schedule->hourly();
                break;
            case 'daily':
                $schedule->daily();
                break;
            case 'dailyAt':
                $this->getConditionWithOption($schedule, $condition, $at);
                break;
            case 'weekly':
                $schedule->weekly();
                break;
            case 'monthly':
                $schedule->monthly();
                break;
            case 'yearly':
                $schedule->yearly();
                break;
        }
    }

    public function getConditionWithOption($schedule, $command, $at)
    {
        switch ($command) {
            case 'dailyAt':
                $schedule->dailyAt($at);
                break;
        }
    }

    public function getCurrentQueue()
    {
        $queue = 'database';
        $services = new \App\Model\MailJob\QueueService();
        $current = $services->where('status', 1)->first();
        if ($current) {
            $queue = $current->short_name;
        }

        return $queue;
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        require base_path('routes/console.php');
    }
}
