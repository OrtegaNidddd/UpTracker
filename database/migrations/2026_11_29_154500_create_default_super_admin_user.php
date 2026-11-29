<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $defaultEmail = env('SUPER_ADMIN_EMAIL', 'superadmin@uptracker.com');
        $defaultPassword = env('SUPER_ADMIN_PASSWORD', 'password');
        $defaultName = env('SUPER_ADMIN_NAME', 'Super Administrador');

        $superAdmin = DB::table('users')->where('email', $defaultEmail)->first();

        if ($superAdmin) {
            DB::table('users')->where('id', $superAdmin->id)->update([
                'password' => Hash::make($defaultPassword),
                'role' => 'super_admin',
            ]);
        } else {
            DB::table('users')->insert([
                'name' => $defaultName,
                'email' => $defaultEmail,
                'password' => Hash::make($defaultPassword),
                'role' => 'super_admin',
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Mantener la integridad de los datos
    }
};
