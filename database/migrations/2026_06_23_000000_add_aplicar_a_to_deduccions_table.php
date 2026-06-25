<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deduccions', function (Blueprint $table) {
            $table->enum('aplicar_a', ['base', 'iva'])->default('base')->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('deduccions', function (Blueprint $table) {
            $table->dropColumn('aplicar_a');
        });
    }
};
