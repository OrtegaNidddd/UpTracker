<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Service;
use App\Models\User;
use App\Services\CpuTelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SuperAdminApiController extends Controller
{
    /**
     * Retorna métricas globales del sistema para el panel de Super Administrador.
     */
    public function overview(CpuTelemetryService $cpuTelemetryService): JsonResponse
    {
        $users = User::all();
        $maxUsers = (int) config('services.uptracker.max_users', 5);
        $maxServicesPerUser = (int) config('services.uptracker.max_services_per_user', 30);

        return response()->json([
            'system' => [
                'total_users' => $users->count(),
                'max_users' => $maxUsers,
                'available_user_slots' => max(0, $maxUsers - $users->count()),
                'super_admins_count' => $users->where('role', User::ROLE_SUPER_ADMIN)->count(),
                'admins_count' => $users->where('role', User::ROLE_ADMIN)->count(),
                'standard_users_count' => $users->where('role', User::ROLE_USER)->count(),
                'total_services' => Service::count(),
                'active_services' => Service::where('is_active', true)->count(),
                'active_incidents' => Incident::whereNull('resolved_at')->count(),
                'max_services_per_user' => $maxServicesPerUser,
            ],
            'cpu_telemetry' => $cpuTelemetryService->getIndependentCpuStats(),
        ]);
    }

    /**
     * Lista todos los usuarios con sus conteos de recursos.
     */
    public function users(): JsonResponse
    {
        $users = User::query()
            ->withCount(['services', 'notificationChannels'])
            ->latest('id')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role_label,
                'is_super_admin' => $user->isSuperAdmin(),
                'services_count' => $user->services_count,
                'notification_channels_count' => $user->notification_channels_count,
                'created_at' => $user->created_at?->toISOString(),
            ]);

        return response()->json([
            'users' => $users,
        ]);
    }

    /**
     * Registra un nuevo usuario con rol específico.
     */
    public function storeUser(Request $request): JsonResponse
    {
        $maxUsers = (int) config('services.uptracker.max_users', 5);

        if (User::count() >= $maxUsers) {
            return response()->json([
                'message' => "Se alcanzó la capacidad máxima permitida de {$maxUsers} personas en el sistema.",
                'errors' => [
                    'email' => ["El sistema no permite más de {$maxUsers} personas."],
                ],
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', Rule::in([User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'message' => 'Usuario creado exitosamente con rol asignado.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role_label,
                'created_at' => $user->created_at?->toISOString(),
            ],
        ], 201);
    }

    /**
     * Actualiza el rol de un usuario.
     */
    public function updateUserRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        if ((int) $user->id === (int) $request->user()->id && $validated['role'] !== User::ROLE_SUPER_ADMIN) {
            return response()->json([
                'message' => 'Por seguridad y continuidad de control, no puedes revocar tus propios privilegios de Super Administrador.',
            ], 422);
        }

        $user->update(['role' => $validated['role']]);

        return response()->json([
            'message' => "Rol del usuario {$user->name} actualizado exitosamente.",
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $user->role_label,
            ],
        ]);
    }

    /**
     * Elimina a un usuario impidiendo la auto-eliminación.
     */
    public function destroyUser(Request $request, User $user): JsonResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return response()->json([
                'message' => 'No puedes eliminar tu propia cuenta de Super Administrador activa.',
            ], 422);
        }

        $userName = $user->name;
        $user->delete();

        return response()->json([
            'message' => "Usuario {$userName} eliminado correctamente del sistema.",
        ]);
    }
}
