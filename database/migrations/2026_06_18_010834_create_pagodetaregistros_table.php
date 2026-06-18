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
        Schema::create('pagodetaregistros', function (Blueprint $table) {
            $table->id();
            $table->string('numero_reg', 10);
            $table->double('valor_reg', 20, 2);
            $table->string('dependencia_afectacion')->nullable();
            $table->date('fecha_reg');
            $table->boolean('estado')->default(1); // 0 == inactivo  &&  1  == activo
            $table->date('newplazoejecucion');
            $table->foreignId('pago_id')->constrained();
            $table->foreignId('tiporegistro_id')->constrained();
            $table->foreignId('registro_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagodetaregistros');
    }
};
