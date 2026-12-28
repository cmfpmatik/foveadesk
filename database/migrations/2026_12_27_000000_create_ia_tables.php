<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('ia_settings')) {
            Schema::create('ia_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nom', 60)->unique();
                $table->longText('valeur')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
        if (!Schema::hasTable('ia_attente')) {
            Schema::create('ia_attente', function (Blueprint $table) {
                $table->unsignedInteger('ticket_id')->primary();
                $table->unsignedInteger('auteur_id')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('ia_attente');
        Schema::dropIfExists('ia_settings');
    }
};
