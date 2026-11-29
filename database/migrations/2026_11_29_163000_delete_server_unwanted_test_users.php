<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $emailsToDelete = [
            'ppa.test.1791212688825@example.com',
            'est_nf_cano@fesc.edu.co',
        ];

        // Obtener IDs de los usuarios a eliminar
        $userIds = DB::table('users')
            ->whereIn('email', $emailsToDelete)
            ->orWhere('email', 'like', 'ppa.test%')
            ->pluck('id');

        if ($userIds->isNotEmpty()) {
            // Eliminar canales de notificación asociados
            DB::table('notification_channels')->whereIn('user_id', $userIds)->delete();

            // Obtener servicios de estos usuarios
            $serviceIds = DB::table('services')->whereIn('user_id', $userIds)->pluck('id');

            if ($serviceIds->isNotEmpty()) {
                DB::table('latency_logs')->whereIn('service_id', $serviceIds)->delete();
                DB::table('incidents')->whereIn('service_id', $serviceIds)->delete();
                DB::table('services')->whereIn('id', $serviceIds)->delete();
            }

            // Eliminar los usuarios
            DB::table('users')->whereIn('id', $userIds)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Operación de limpieza no reversible
    }
};
