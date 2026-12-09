<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('movimientos', 'observaciones_firma')) {
            Schema::table('movimientos', function (Blueprint $table) {
                $table->text('observaciones_firma')->nullable()->after('fecha_firma');
            });
        }

        if (Schema::hasColumn('movimientos', 'archivo_fisico')) {
            DB::table('movimientos')
                ->whereNotNull('archivo_fisico')
                ->update(['observaciones_firma' => DB::raw('archivo_fisico')]);

            Schema::table('movimientos', function (Blueprint $table) {
                $table->dropColumn('archivo_fisico');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('movimientos', 'archivo_fisico')) {
            Schema::table('movimientos', function (Blueprint $table) {
                $table->string('archivo_fisico', 150)->nullable()->after('fecha_firma');
            });
        }

        if (Schema::hasColumn('movimientos', 'observaciones_firma')) {
            DB::table('movimientos')
                ->whereNotNull('observaciones_firma')
                ->update(['archivo_fisico' => DB::raw('observaciones_firma')]);

            Schema::table('movimientos', function (Blueprint $table) {
                $table->dropColumn('observaciones_firma');
            });
        }
    }
};
