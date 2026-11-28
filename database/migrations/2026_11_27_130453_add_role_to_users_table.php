<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 30)->default('user')->after('password')->index();
            });
        }

        // Asegurar la existencia del Super Administrador por defecto para despliegue
        $defaultEmail = env('SUPER_ADMIN_EMAIL', 'superadmin@uptracker.com');
        $defaultPassword = env('SUPER_ADMIN_PASSWORD', 'password');
        $defaultName = env('SUPER_ADMIN_NAME', 'Super Administrador');

        $superAdmin = DB::table('users')->where('email', $defaultEmail)->first();

        if ($superAdmin) {
            DB::table('users')->where('id', $superAdmin->id)->update([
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
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
