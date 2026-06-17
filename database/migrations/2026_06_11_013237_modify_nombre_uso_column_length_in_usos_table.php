<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usos', function (Blueprint $table) {
            $table->string('nombre_uso', 500)->change();
        });
    }

    public function down(): void
    {
        Schema::table('usos', function (Blueprint $table) {
            $table->string('nombre_uso', 191)->change();
        });
    }
};
