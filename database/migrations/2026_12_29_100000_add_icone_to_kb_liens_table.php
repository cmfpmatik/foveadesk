<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('kb_liens', 'icone')) {
            Schema::table('kb_liens', function (Blueprint $table) {
                $table->text('icone')->nullable();
                $table->timestamp('icone_le')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('kb_liens', function (Blueprint $table) {
            $table->dropColumn(['icone', 'icone_le']);
        });
    }
};
