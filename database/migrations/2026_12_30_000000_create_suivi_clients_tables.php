<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('suivi_settings')) {
            Schema::create('suivi_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nom', 60)->unique();
                $table->longText('valeur')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
        if (!Schema::hasTable('relances_tickets')) {
            Schema::create('relances_tickets', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('ticket_id');
                // Réponse restée sans suite : une nouvelle réponse du support ouvre un nouveau cycle. 0 pour un arrêt.
                $table->unsignedInteger('thread_id')->default(0);
                // 1 : rappel, 2 : proposition de clôture, 0 : ne plus relancer ce ticket.
                $table->unsignedTinyInteger('etape');
                $table->timestamp('created_at')->nullable();
                $table->unique(['ticket_id', 'thread_id', 'etape']);
            });
        }
        if (!Schema::hasTable('credits_alertes')) {
            Schema::create('credits_alertes', function (Blueprint $table) {
                $table->unsignedInteger('org_id')->primary();
                // 1 : crédit bas, 2 : crédit épuisé.
                $table->unsignedTinyInteger('niveau');
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('credits_alertes');
        Schema::dropIfExists('relances_tickets');
        Schema::dropIfExists('suivi_settings');
    }
};
