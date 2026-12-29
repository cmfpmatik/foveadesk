<?php

namespace App\Console\Commands;

use App\Services\SuiviClients;
use Illuminate\Console\Command;

/** Relances des clients silencieux et alertes de crédit temps (lancée chaque heure, aux heures de bureau). */
class SuiviDesClients extends Command
{
    protected $signature = 'suivi:clients';

    protected $description = 'Relance les clients silencieux et signale les crédits temps bas';

    public function handle()
    {
        if (!isInstall()) {
            return;
        }
        // Une panne d'un côté ne doit pas empêcher l'autre.
        foreach (['relancer', 'alerterCredits'] as $tache) {
            try {
                $this->info($tache.' : '.SuiviClients::$tache());
            } catch (\Throwable $e) {
                \Log::error('Suivi des clients ('.$tache.') : '.$e->getMessage());
            }
        }
    }
}
