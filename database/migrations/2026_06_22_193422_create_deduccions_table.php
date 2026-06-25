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
        Schema::create('deduccions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('porcentaje', 5, 2);
            $table->decimal('base_minima_uvt', 10, 2);
            $table->enum('aplicar_a', ['base', 'iva'])->default('base');
            $table->boolean('is_active')->default(true);
            $table->foreignId('tipodeduccion_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deduccions');
    }
};
