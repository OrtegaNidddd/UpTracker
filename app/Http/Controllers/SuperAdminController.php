<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Service;
use App\Models\User;
use App\Services\CpuTelemetryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    /**
     * Muestra el panel maestro de gestión de usuarios y métricas globales del sistema.
     */
    public function index(Request $request, CpuTelemetryService $cpuTelemetryService): View
    {
        $users = User::query()
            ->with([
                'services' => fn ($q) => $q->with('openIncident')->latest(),
                'notificationChannels' => fn ($q) => $q->latest(),
            ])
            ->withCount(['services', 'notificationChannels'])
            ->latest('id')
            ->get();

        $allServices = Service::query()
            ->with([
                'user',
                'openIncident',
                'latencyLogs' => fn ($q) => $q->latest('checked_at')->limit(1),
            ])
            ->latest('id')
            ->get();

        $recentIncidents = Incident::query()
            ->with(['service.user'])
            ->latest('started_at')
            ->limit(20)
            ->get();

        $maxUsers = (int) config('services.uptracker.max_users', 5);
        $maxServicesPerUser = (int) config('services.uptracker.max_services_per_user', 30);

        $metrics = [
            'total_users' => $users->count(),
            'max_users' => $maxUsers,
            'available_user_slots' => max(0, $maxUsers - $users->count()),
            'super_admins_count' => $users->where('role', User::ROLE_SUPER_ADMIN)->count(),
            'admins_count' => $users->where('role', User::ROLE_ADMIN)->count(),
            'standard_users_count' => $users->where('role', User::ROLE_USER)->count(),
            'total_services' => $allServices->count(),
            'active_services' => $allServices->where('is_active', true)->count(),
            'offline_services' => $allServices->where('status', 'offline')->count(),
            'active_incidents' => Incident::whereNull('resolved_at')->count(),
            'max_services_per_user' => $maxServicesPerUser,
            'system_capacity_percent' => $maxUsers > 0 ? round(($users->count() / $maxUsers) * 100, 1) : 0,
        ];

        $cpuStats = $cpuTelemetryService->getIndependentCpuStats();

        return view('admin.users.index', compact('users', 'allServices', 'recentIncidents', 'metrics', 'cpuStats'));
    }

    /**
     * Registra un nuevo usuario con el rol especificado desde el panel maestro.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxUsers = (int) config('services.uptracker.max_users', 5);

        if (User::count() >= $maxUsers) {
            return back()->withErrors([
                'email' => "Se alcanzó la capacidad máxima permitida de {$maxUsers} personas en el sistema.",
            ])->withInput();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in([User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'email_verified_at' => now(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Usuario {$validated['name']} registrado exitosamente con rol {$validated['role']}.");
    }

    /**
     * Actualiza el rol de un usuario existente garantizando la protección de la propia cuenta activa.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        if ((int) $user->id === (int) $request->user()->id && $validated['role'] !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors([
                'role' => 'Por seguridad y continuidad de control, no puedes revocar tus propios privilegios de Super Administrador.',
            ]);
        }

        $user->update(['role' => $validated['role']]);

        return redirect()->route('admin.users.index')
            ->with('success', "Rol del usuario {$user->name} actualizado a {$user->role_label}.");
    }

    /**
     * Elimina a un usuario y todos sus recursos asociados, impidiendo el autosuicidio de cuenta.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors([
                'delete' => 'No puedes eliminar tu propia cuenta de Super Administrador activa.',
            ]);
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Usuario {$userName} y sus servicios asociados eliminados correctamente.");
    }
}
