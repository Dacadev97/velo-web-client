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
        Schema::create('grupo_familiars', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->foreignId('usuario_principal_id')->constrained('users')->onDelete('cascade');
            $table->decimal('descuento', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grupo_familiars');
    }
};
