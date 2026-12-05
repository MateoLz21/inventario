<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipo_codigos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('codigo', 16);
            $table->date('vigente_desde');
            $table->date('vigente_hasta')->nullable();
            $table->enum('motivo', ['alta', 'transferencia'])->default('alta');
            $table->timestamps();

            $table->index('codigo');
            $table->index(['equipo_id', 'vigente_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipo_codigos');
    }
};
