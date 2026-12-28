<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('kb_liens')) {
            Schema::create('kb_liens', function (Blueprint $table) {
                $table->increments('id');
                $table->string('rubrique', 100);
                $table->string('nom', 150);
                $table->string('url', 1000);
                $table->string('description', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('kb_liens');
    }
};
