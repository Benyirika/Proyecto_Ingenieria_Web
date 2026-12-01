<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            if (! Schema::hasColumn('rooms', 'estado_operativo')) {
                $table->string('estado_operativo', 20)->default('disponible')->after('floor');
            }
            if (! Schema::hasColumn('rooms', 'estado_limpieza')) {
                $table->string('estado_limpieza', 20)->default('limpia')->after('estado_operativo');
            }
            if (! Schema::hasColumn('rooms', 'prioridad_limpieza')) {
                $table->string('prioridad_limpieza', 20)->default('normal')->after('estado_limpieza');
            }
        });

        // Sincronizar datos iniciales con physical_status y priority si existen
        if (Schema::hasColumn('rooms', 'physical_status')) {
            DB::table('rooms')->update([
                'estado_limpieza' => DB::raw("CASE WHEN physical_status IS NOT NULL THEN physical_status ELSE 'limpia' END"),
                'estado_operativo' => DB::raw("CASE WHEN physical_status = 'mantenimiento' THEN 'mantenimiento' ELSE 'disponible' END"),
                'prioridad_limpieza' => DB::raw("CASE WHEN priority IS NOT NULL THEN priority ELSE 'normal' END"),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            if (Schema::hasColumn('rooms', 'prioridad_limpieza')) {
                $table->dropColumn('prioridad_limpieza');
            }
            if (Schema::hasColumn('rooms', 'estado_limpieza')) {
                $table->dropColumn('estado_limpieza');
            }
            if (Schema::hasColumn('rooms', 'estado_operativo')) {
                $table->dropColumn('estado_operativo');
            }
        });
    }
};
