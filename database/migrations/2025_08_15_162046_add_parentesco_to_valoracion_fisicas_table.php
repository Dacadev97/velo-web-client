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
        Schema::table('valoracion_fisicas', function (Blueprint $table) {
            $table->string('parentesco')->nullable()->after('contacto_emergencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('valoracion_fisicas', function (Blueprint $table) {
            $table->dropColumn('parentesco');
        });
    }
};
