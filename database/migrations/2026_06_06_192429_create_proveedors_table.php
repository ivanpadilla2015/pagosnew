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
        Schema::create('proveedors', function (Blueprint $table) {
            $table->id();

            $table->string('nombre');
            $table->string('nit')->unique();
            $table->string('digver')->nullable(); // Se agrega nullable por si algunos NIT no lo tienen

            $table->string('email')->unique();
            $table->string('telefono')->nullable();
            $table->string('direccion')->nullable();

            // Corregido de "repreleagal" a "representante_legal" por convención
            $table->string('representante_legal')->nullable();

            // tinyInteger es ideal para valores pequeños como 1 o 2
            $table->tinyInteger('tipoper')->default(1)->comment('1 = Persona Jurídica, 2 = Persona Natural');

            // Boolean es la mejor práctica para "Sí/No" (true = Sí, false = No)
            $table->boolean('regimensimpli')->default(false)->comment('true = Sí, false = No');

            $table->string('cuenta_bancaria')->nullable();
            $table->string('numero_cuenta')->nullable();
            $table->tinyInteger('tipocuenta')->default(1)->comment('1 = Ahorros, 2 = Corriente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proveedors');
    }
};
