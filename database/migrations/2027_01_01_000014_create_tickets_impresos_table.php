<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets_impresos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('formato', ['pequeno', 'grande']);
            $table->string('codigo_impreso', 16);
            $table->date('fecha_ticket');
            $table->date('fecha_mant_programado')->nullable();
            $table->date('fecha_mant_proximo')->nullable();
            $table->string('motivo_reimpresion', 255)->nullable();
            $table->timestamps();

            $table->index(['equipo_id', 'formato', 'fecha_ticket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets_impresos');
    }
};
