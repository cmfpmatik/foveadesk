<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('temps_passes')) {
            Schema::create('temps_passes', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('ticket_id')->index();
                // Numéro et client notés à la saisie : le décompte reste juste si le ticket est supprimé ou change de client.
                $table->string('ticket_numero', 100)->nullable();
                $table->unsignedInteger('org_id')->nullable()->index();
                $table->unsignedInteger('user_id')->index();
                $table->date('jour')->index();
                $table->unsignedInteger('minutes');
                $table->string('type', 20);
                $table->string('commentaire', 500)->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('credits_temps')) {
            Schema::create('credits_temps', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('org_id')->index();
                $table->unsignedInteger('user_id');
                $table->date('jour');
                $table->integer('minutes');
                $table->string('libelle', 200)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('credits_temps');
        Schema::dropIfExists('temps_passes');
    }
};
