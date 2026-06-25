<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagodetas', function (Blueprint $table) {
            $table->double('basefac', 20, 2)->default(0)->after('valorfac');
            $table->double('ivafac', 20, 2)->default(0)->after('basefac');
        });
    }

    public function down(): void
    {
        Schema::table('pagodetas', function (Blueprint $table) {
            $table->dropColumn(['basefac', 'ivafac']);
        });
    }
};
