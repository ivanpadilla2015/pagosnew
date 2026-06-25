<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('deduccions', function (Blueprint $table) {
            $table->enum('tipootro', ['comercial', 'servicio'])->default('servicio')->after('aplicar_a');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deduccions', function (Blueprint $table) {
            $table->dropColumn('tipootro');
        });
    }
};
