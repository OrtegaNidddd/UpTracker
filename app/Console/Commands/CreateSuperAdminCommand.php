<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'uptracker:super-admin
                            {email? : Correo electrónico del super administrador}
                            {--name= : Nombre completo del usuario}
                            {--password= : Contraseña de acceso}
                            {--promote : Si el usuario ya existe, actualizar su rol a Super Administrador}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crea o promueve un usuario con privilegios de Super Administrador en UpTracker';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');

        if (! $email) {
            $email = $this->ask('Correo electrónico del Super Administrador');
        }

        $email = strtolower(trim((string) $email));

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            $this->error('El correo electrónico proporcionado no es válido.');

            return self::FAILURE;
        }

        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            if ($existingUser->isSuperAdmin()) {
                $this->info("El usuario [{$email}] ya cuenta con el rol de Super Administrador.");

                return self::SUCCESS;
            }

            $shouldPromote = $this->option('promote') || $this->confirm("El usuario [{$email}] ya existe. ¿Deseas promoverlo a Super Administrador?", true);

            if (! $shouldPromote) {
                $this->warn('Operación cancelada. El usuario no fue modificado.');

                return self::SUCCESS;
            }

            $existingUser->update([
                'role' => User::ROLE_SUPER_ADMIN,
            ]);

            $this->components->info("¡El usuario [{$existingUser->email}] ha sido promovido exitosamente a Super Administrador!");

            return self::SUCCESS;
        }

        $name = $this->option('name');
        if (! $name) {
            $name = $this->ask('Nombre del Super Administrador', 'Super Administrador');
        }

        $password = $this->option('password');
        if (! $password) {
            $password = $this->secret('Contraseña (mínimo 8 caracteres)');
        }

        if (! $password || strlen($password) < 8) {
            $this->error('La contraseña debe tener al menos 8 caracteres.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => User::ROLE_SUPER_ADMIN,
            'email_verified_at' => now(),
        ]);

        $this->components->info('¡Super Administrador creado exitosamente!');
        $this->table(
            ['ID', 'Nombre', 'Email', 'Rol', 'Creado'],
            [
                [$user->id, $user->name, $user->email, $user->role_label, $user->created_at?->toDateTimeString()],
            ]
        );

        return self::SUCCESS;
    }
}
