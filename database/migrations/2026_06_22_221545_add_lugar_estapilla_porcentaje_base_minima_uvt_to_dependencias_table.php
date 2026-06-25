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
        Schema::table('dependencias', function (Blueprint $table) {
            $table->string('lugar')->nullable()->after('name');
            $table->string('estapilla')->nullable()->after('lugar');
            $table->decimal('porcentaje', 5, 2)->nullable()->after('estapilla');
            $table->decimal('base_minima_uvt', 10, 2)->nullable()->after('porcentaje');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dependencias', function (Blueprint $table) {
            $table->dropColumn(['lugar', 'estapilla', 'porcentaje', 'base_minima_uvt']);
        });
    }
};
