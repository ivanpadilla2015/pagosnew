<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deduccion_proveedors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedors');
            $table->foreignId('deduccion_id')->constrained('deduccions');
            $table->timestamps();

            $table->unique(['proveedor_id', 'deduccion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduccion_proveedors');
    }
};
