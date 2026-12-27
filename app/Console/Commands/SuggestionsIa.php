<?php

namespace App\Console\Commands;

use App\Services\AssistantIa;
use Illuminate\Console\Command;

/**
 * Traite les suggestions IA demandées par l'affectation des tickets (lancée chaque minute).
 */
class SuggestionsIa extends Command
{
    protected $signature = 'ia:suggestions';

    protected $description = "Ajoute la suggestion de l'IA aux tickets qui viennent d'être affectés";

    public function handle()
    {
        AssistantIa::traiterAttente();
    }
}
