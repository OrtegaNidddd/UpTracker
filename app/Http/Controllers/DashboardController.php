<?php

namespace App\Http\Controllers;

use App\Models\LatencyLog;
use App\Models\Service;
use App\Models\User;
use App\Services\CpuTelemetryService;
use App\Services\SlaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    /**
     * Muestra el panel principal con el estado e historial de cada página web y las estadísticas de CPU independientes del servidor.
     */
    public function index(Request $request, CpuTelemetryService $cpuTelemetryService): View
    {
        $user = $request->user();
        $cpuStats = $cpuTelemetryService->getIndependentCpuStats();
        $scopeInfo = [
            'max_services' => (int) config('services.uptracker.max_services_per_user', 30),
            'max_users' => (int) config('services.uptracker.max_users', 5),
            'current_users' => User::count(),
        ];

        $selectedUserId = ($user->isSuperAdmin() && $request->filled('filter_user_id'))
            ? (int) $request->input('filter_user_id')
            : null;
        $viewAll = $user->isSuperAdmin() && $request->boolean('view_all');

        $registeredUsers = $user->isSuperAdmin()
            ? User::withCount('services')->orderBy('name')->get()
            : collect();

        // 1. Aislamiento multiusuario estricto y precarga de incidentes abiertos (con soporte de vista global para Super Admin)
        if ($user->isSuperAdmin() && $viewAll) {
            $services = Service::with(['openIncident', 'user'])
                ->latest()
                ->get();
        } elseif ($user->isSuperAdmin() && $selectedUserId) {
            $services = Service::where('user_id', $selectedUserId)
                ->with(['openIncident', 'user'])
                ->latest()
                ->get();
        } else {
            $services = $user->services()
                ->with(['openIncident'])
                ->latest()
                ->get();
        }

        if ($services->isEmpty()) {
            return view('dashboard', [
                'services' => $services,
                'cpuStats' => $cpuStats,
                'scopeInfo' => $scopeInfo,
                'registeredUsers' => $registeredUsers,
                'selectedUserId' => $selectedUserId,
                'viewAll' => $viewAll,
            ]);
        }

        $serviceIds = $services->pluck('id');
        $twentyFourHoursAgo = now()->subHours(24);

        // 2. Consulta agregada por lotes para calcular el uptime de 24h sin problema N+1
        try {
            $uptimeStats = LatencyLog::query()
                ->whereIn('service_id', $serviceIds)
                ->where('checked_at', '>=', $twentyFourHoursAgo)
                ->selectRaw("service_id, COUNT(*) as total_checks, SUM(CASE WHEN status = 'Up' THEN 1 ELSE 0 END) as up_checks")
                ->groupBy('service_id')
                ->get()
                ->keyBy('service_id');
        } catch (\Throwable $e) {
            Log::error("Error consultando uptime 24h: {$e->getMessage()}");
            $uptimeStats = collect();
        }

        $slaService = app(SlaService::class);
        $slaCompliantCount = 0;
        $slaAtRiskCount = 0;
        $slaBreachedCount = 0;

        // 3. Procesar métricas e histórico de 50 registros por servicio para Chart.js y SLA
        foreach ($services as $service) {
            $stats = $uptimeStats->get($service->id);
            $totalChecks = $stats ? (int) $stats->total_checks : 0;
            $upChecks = $stats ? (int) $stats->up_checks : 0;

            $service->uptime_24h = $totalChecks > 0
                ? round(($upChecks / $totalChecks) * 100, 2)
                : 100.0;

            // Análisis y cálculo SLA/SLO (30 días) con manejo seguro ante fallos
            try {
                $sla = $slaService->calculateSla($service, 30);
                $service->sla = $sla;
                $service->sla_trend = $slaService->getHistoricalTrend($service, 7);

                match ($sla['status']) {
                    'Cumple' => $slaCompliantCount++,
                    'En riesgo' => $slaAtRiskCount++,
                    default => $slaBreachedCount++,
                };
            } catch (\Throwable $e) {
                Log::error("Error calculando SLA para servicio [{$service->id}]: {$e->getMessage()}");
                $service->sla = null;
                $service->sla_trend = collect();
            }

            // Obtener los 50 logs más recientes ordenados cronológicamente (antiguo -> reciente)
            $recentLogs = $service->latencyLogs()
                ->latest('checked_at')
                ->limit(50)
                ->get()
                ->reverse()
                ->values();

            $service->latency_history = $recentLogs;

            // Datos formateados listos para Chart.js
            $service->chart_labels = $recentLogs->map(
                fn (LatencyLog $log) => $log->checked_at?->format('H:i:s') ?? ''
            )->all();

            $service->chart_data = $recentLogs->map(
                fn (LatencyLog $log) => $log->latency_ms
            )->all();
        }

        $slaSummary = [
            'compliant' => $slaCompliantCount,
            'at_risk' => $slaAtRiskCount,
            'breached' => $slaBreachedCount,
            'overall_rate' => $services->count() > 0 ? round(($slaCompliantCount / $services->count()) * 100, 1) : 100.0,
        ];

        return view('dashboard', compact('services', 'slaSummary', 'cpuStats', 'scopeInfo', 'registeredUsers', 'selectedUserId', 'viewAll'));
    }
}
