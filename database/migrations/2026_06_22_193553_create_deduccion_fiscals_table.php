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
        Schema::create('deduccion_fiscals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regional_id')->constrained('regionals')->onDelete('cascade');
            $table->foreignId('rubro_id')->constrained('rubros')->onDelete('cascade');
            $table->foreignId('deduccion_id')->constrained('deducciones')->onDelete('cascade');
            // Restricción única: No puedes repetir la misma deducción para el mismo rubro en la misma regional
            $table->unique(['regional_id', 'rubro_id', 'deduccion_id'], 'regional_rubro_deduccion_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deduccion_fiscals');
    }
};
