<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private $colonnes = ['couleur_principale', 'couleur_secondaire', 'couleur_menu'];

    public function up()
    {
        foreach ($this->colonnes as $colonne) {
            if (!Schema::hasColumn('settings_company', $colonne)) {
                Schema::table('settings_company', function (Blueprint $table) use ($colonne) {
                    $table->string($colonne, 7)->nullable();
                });
            }
        }
    }

    public function down()
    {
        foreach ($this->colonnes as $colonne) {
            if (Schema::hasColumn('settings_company', $colonne)) {
                Schema::table('settings_company', function (Blueprint $table) use ($colonne) {
                    $table->dropColumn($colonne);
                });
            }
        }
    }
};
