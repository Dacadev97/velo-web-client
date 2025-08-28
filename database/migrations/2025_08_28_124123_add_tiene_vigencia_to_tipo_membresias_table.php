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
        Schema::table('tipo_membresias', function (Blueprint $table) {
            $table->boolean('tiene_vigencia')->default(false)->after('es_plan_escolar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tipo_membresias', function (Blueprint $table) {
            $table->dropColumn('tiene_vigencia');
        });
    }
};
