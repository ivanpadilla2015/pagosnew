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
        Schema::create('pagodetarubros', function (Blueprint $table) {
            $table->id();
            $table->double('valor_rubro', 20, 2);
            $table->double('saldo_anterior', 20, 2);
            $table->double('saldo_rubro', 20, 2);
            $table->foreignId('rubro_id')->constrained(); // pertenece a un pagodeterubro
            $table->foreignId('movirubro_id')->constrained();
            $table->foreignId('registro_id')->constrained();
            $table->foreignId('pago_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagodetarubros');
    }
};
