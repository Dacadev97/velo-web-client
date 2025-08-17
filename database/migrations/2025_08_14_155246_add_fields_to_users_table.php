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
        Schema::table('users', function (Blueprint $table) {
            $table->string('tipo_sangre')->nullable()->after('email');
            $table->string('contacto_emergencia')->nullable()->after('tipo_sangre');
            $table->string('telefono_emergencia')->nullable()->after('contacto_emergencia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tipo_sangre', 'contacto_emergencia', 'telefono_emergencia']);
        });
    }
};
