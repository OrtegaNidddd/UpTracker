<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-extrabold text-2xl text-brand-dark leading-tight flex items-center gap-2">
                        <x-reicon name="chart-square" class="w-6 h-6 text-brand-primary" />
                        Dashboard de Telemetría en Tiempo Real
                    </h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        WebSockets Activo
                    </span>
                </div>
                <p class="text-xs text-brand-muted mt-1">Supervisión reactiva vía Laravel Reverb con curvas de latencia Chart.js actualizadas en vivo.</p>
            </div>

            <div class="flex items-center gap-2">
                <!-- Recarga automática silenciosa cada 1 minuto (sin contador visual) -->
                <script>
                    setTimeout(() => window.location.reload(), 60000);
                </script>

                <a href="{{ route('services.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg shadow-xs transition">
                    <x-reicon name="server" class="w-4 h-4 text-slate-400" />
                    Gestionar Endpoints
                </a>

                <a href="{{ route('notification-channels.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg shadow-xs transition">
                    <x-reicon name="bell" class="w-4 h-4 text-slate-400" />
                    Canales de Alerta
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Barra de Super Administrador (Exclusiva) -->
            @if (Auth::user()?->isSuperAdmin())
                <div class="bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-white border border-amber-300 rounded-2xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold shadow-xs shrink-0">
                            <x-reicon name="shield-check" class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-sm text-amber-950">Modo Super Administrador — Vista Ampliada</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 uppercase">Control Total</span>
                            </div>
                            <p class="text-xs text-amber-800/80 mt-0.5">
                                Puedes auditar los servicios de cualquier usuario registrado o inspeccionar el ecosistema completo.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Toggle Ver Todos los Endpoints -->
                        <a 
                            href="{{ route('dashboard', ($viewAll ?? false) ? [] : ['view_all' => 1]) }}"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition border {{ ($viewAll ?? false) ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}"
                        >
                            {{ ($viewAll ?? false) ? '✓ Viendo Todos los Endpoints' : 'Ver Todos los Endpoints Globales' }}
                        </a>

                        <!-- Selector para filtrar por Usuario -->
                        @if (isset($registeredUsers) && $registeredUsers->isNotEmpty())
                            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-1.5">
                                <select 
                                    name="filter_user_id" 
                                    onchange="this.form.submit()" 
                                    class="text-xs py-1.5 px-3 rounded-lg border-slate-200 bg-white text-slate-700 font-medium focus:ring-amber-500 focus:border-amber-500 shadow-2xs"
                                >
                                    <option value="">Filtrar por Usuario Registrado...</option>
                                    @foreach ($registeredUsers as $regUser)
                                        <option value="{{ $regUser->id }}" {{ ($selectedUserId ?? null) == $regUser->id ? 'selected' : '' }}>
                                            {{ $regUser->name }} ({{ $regUser->services_count }} endpoints)
                                        </option>
                                    @endforeach
                                </select>
                                @if (!empty($selectedUserId) || !empty($viewAll))
                                    <a href="{{ route('dashboard') }}" class="p-1.5 text-xs text-slate-400 hover:text-slate-600 rounded bg-white border border-slate-200" title="Restablecer filtro">
                                        <x-reicon name="close-circle" class="w-4 h-4" />
                                    </a>
                                @endif
                            </form>
                        @endif

                        <!-- Enlace directo al Centro de Mando Maestro -->
                        <a 
                            href="{{ route('admin.dashboard') }}" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-xs transition"
                        >
                            <span>Centro de Mando</span>
                            <x-reicon name="chevron-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            @endif

            <!-- 1. Tarjetas de Resumen General y CPU Independiente del Servidor -->
            @php
                $totalServices = $services->count();$avgUptime = $totalServices > 0 ? round($services->avg('uptime_24h'), 2) : 100.0;
                $activeIncidentsCount =$services->filter(fn ($s) =>$s->openIncident !== null)->count();
                $maxServices = $scopeInfo['max_services'] ?? 30;
                $maxUsers = $scopeInfo['max_users'] ?? 5;
            @endphp

            <!-- Aviso de Alcance, Conectividad e Independencia del Servidor -->
            <div class="bg-blue-50/70 border border-blue-200 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs text-slate-700">
                <div class="flex items-start gap-2.5">
                    <span class="px-2 py-0.5 rounded bg-brand-primary text-white font-bold uppercase text-[10px] shrink-0 mt-0.5">Alcance Operativo</span>
                    <p class="leading-relaxed">
                        Plataforma enfocada en <strong>páginas web con poca afluencia de personas</strong> (capacidad: <strong>máx. {{ $maxServices }} páginas</strong> y <strong>máx. {{ $maxUsers }} personas</strong>).
                        <strong>Nota:</strong> El rendimiento y la velocidad medida dependen de la conexión a internet. Avisos activos por <strong>Correo Electrónico y WhatsApp</strong>.
                    </p>
                </div>
                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg shrink-0">
                    ISO/IEC 25010 &bull; WCAG 2.2
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Servicios Supervisados</span>
                    <p class="text-3xl font-black text-brand-dark mt-2">{{ $totalServices }} <span class="text-sm font-semibold text-slate-400">/ {{ $maxServices }}</span></p>
                    <span class="text-[11px] text-slate-400">Páginas de bajo tráfico</span>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Disponibilidad Promedio (24h)</span>
                    <p class="text-3xl font-black text-emerald-600 mt-2">{{ $avgUptime }}%</p>
                    <span class="text-[11px] text-slate-400">Tiempo encendido</span>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Incidentes Activos</span>
                    <p class="text-3xl font-black {{ $activeIncidentsCount > 0 ? 'text-rose-600' : 'text-slate-700' }} mt-2">
                        {{ $activeIncidentsCount }}
                    </p>
                    <span class="text-[11px] text-slate-400">Avisos por Email y WhatsApp</span>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">CPU Aplicación (Aislado)</span>
                    <p class="text-3xl font-black text-emerald-600 mt-2">{{ $cpuStats['total_normalized_percent'] ?? 2.23 }}%</p>
                    <span class="text-[11px] text-slate-400">Independiente del servidor (&le; {{ $cpuStats['threshold_percent'] ?? 15 }}%)</span>
                </div>
            </div>

            <!-- 1.1 Tarjetas de Gestión y Análisis de Niveles de Servicio (SLA/SLO) -->
            @if(isset($slaSummary))
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-bold text-base text-brand-dark flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-brand-primary"></span>
                            Gestión y Análisis de Niveles de Servicio (SLA / SLO / Error Budget)
                        </h3>
                        <p class="text-xs text-brand-muted mt-0.5">Supervisión proactiva de acuerdos de nivel de servicio y cálculo de presupuesto de error.</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700">Ventana: 30 Días</span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 text-center">
                        <span class="text-[11px] font-bold uppercase text-brand-muted tracking-wider">Cumplimiento Global SLO</span>
                        <p class="text-2xl font-black text-brand-primary mt-1">{{ $slaSummary['overall_rate'] }}%</p>
                        <span class="text-[10px] text-slate-400">Meta general de servicios</span>
                    </div>
                    <div class="bg-emerald-50/60 p-4 rounded-xl border border-emerald-100 text-center">
                        <span class="text-[11px] font-bold uppercase text-emerald-700 tracking-wider">Cumple</span>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $slaSummary['compliant'] }}</p>
                        <span class="text-[10px] text-emerald-600/70">SLI &ge; SLO objetivo</span>
                    </div>
                    <div class="bg-amber-50/60 p-4 rounded-xl border border-amber-100 text-center">
                        <span class="text-[11px] font-bold uppercase text-amber-700 tracking-wider">En Riesgo (Preventivo)</span>
                        <p class="text-2xl font-black text-amber-600 mt-1">{{ $slaSummary['at_risk'] }}</p>
                        <span class="text-[10px] text-amber-600/70">Error budget consumiéndose</span>
                    </div>
                    <div class="bg-rose-50/60 p-4 rounded-xl border border-rose-100 text-center">
                        <span class="text-[11px] font-bold uppercase text-rose-700 tracking-wider">Incumple</span>
                        <p class="text-2xl font-black text-rose-600 mt-1">{{ $slaSummary['breached'] }}</p>
                        <span class="text-[10px] text-rose-600/70">SLI violó el SLO</span>
                    </div>
                </div>
            </div>
            @endif

            <!-- 2. Tarjetas de Servicios con Histórico y Chart.js en Tiempo Real -->
            <div class="space-y-6">
                @forelse ($services as $service)
                    @php
                        $latestLog = $service->latency_history?->last() ?? $service->latencyLogs->first();
                        $currentLatency = $latestLog?->latency_ms;
                        $latestLogId = $latestLog?->id ?? 0;
                    @endphp
                    <div 
                        class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-6 space-y-5 transition hover:shadow-md"
                        x-data="{
                            serviceId: {{ $service->id }},
                            uptime: {{ $service->uptime_24h }},
                            status: '{{ $service->status }}',
                            currentLatency: {{ $currentLatency !== null ? $currentLatency : 'null' }},
                            labels: {{ json_encode($service->chart_labels) }},
                            data: {{ json_encode($service->chart_data) }},
                            lastLogId: {{ $latestLogId }},
                            chart: null,
                            init() {
                                const canvas = document.getElementById('chart-service-' + this.serviceId);
                                if (canvas && window.Chart) {
                                    const ctx = canvas.getContext('2d');
                                    const gradient = ctx.createLinearGradient(0, 0, 0, 160);
                                    gradient.addColorStop(0, 'rgba(0, 112, 243, 0.22)');
                                    gradient.addColorStop(1, 'rgba(0, 112, 243, 0.00)');

                                    this.chart = new window.Chart(ctx, {
                                        type: 'line',
                                        data: {
                                            labels: this.labels,
                                            datasets: [{
                                                data: this.data,
                                                borderColor: '#0070F3',
                                                borderWidth: 2,
                                                backgroundColor: gradient,
                                                fill: true,
                                                tension: 0.35,
                                                pointRadius: 2.5,
                                                pointHoverRadius: 6,
                                                pointHitRadius: 12,
                                                pointBackgroundColor: '#0070F3',
                                                pointBorderColor: '#FFFFFF',
                                                pointBorderWidth: 1.5,
                                            }]
                                        },
                                        options: {
                                            responsive: true,
                                            maintainAspectRatio: false,
                                            animation: { duration: 400 },
                                            interaction: {
                                                mode: 'index',
                                                intersect: false,
                                            },
                                            plugins: {
                                                legend: { display: false },
                                                tooltip: {
                                                    enabled: true,
                                                    backgroundColor: '#0D192B',
                                                    titleFont: { size: 12, weight: 'bold' },
                                                    bodyFont: { size: 12 },
                                                    padding: 10,
                                                    cornerRadius: 8,
                                                    callbacks: {
                                                        title: (items) => items.length ? `Hora: ${items[0].label}` : '',
                                                        label: (c) => `Latencia: ${c.parsed.y} ms`,
                                                    }
                                                }
                                            },
                                            scales: {
                                                y: {
                                                    beginAtZero: true,
                                                    grid: { color: 'rgba(241, 245, 249, 1)' },
                                                    ticks: { color: '#94A3B8', font: { size: 10 }, callback: v => `${v}ms` }
                                                },
                                                x: {
                                                    grid: { display: false },
                                                    ticks: { color: '#94A3B8', font: { size: 10 }, maxTicksLimit: 8 }
                                                }
                                            }
                                        }
                                    });
                                }

                                const handleUpdate = (e) => {
                                    if (Number(e.service_id) === Number(this.serviceId)) {
                                        this.currentLatency = e.latency_ms;
                                        this.status = e.status === 'Up' ? 'online' : 'offline';
                                        
                                        const time = new Date(e.checked_at || Date.now()).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                                        this.labels.push(time);
                                        this.data.push(e.latency_ms || 0);
                                        if (this.labels.length > 50) {
                                            this.labels.shift();
                                            this.data.shift();
                                        }
                                        if (this.chart) {
                                            this.chart.data.labels = [...this.labels];
                                            this.chart.data.datasets[0].data = [...this.data];
                                            this.chart.update('none');
                                        }

                                        if (e.status !== 'Up') {
                                            window.dispatchEvent(new CustomEvent('notify', {
                                                detail: { message: `Alerta: Endpoint {{ $service->name }} ha caído (${e.http_status_code || 'Error de conexión'})`, type: 'error' }
                                            }));
                                        }
                                    }
                                };

                                if (window.Echo) {
                                    const channel = window.Echo.private('user.{{ auth()->id() }}.services');
                                    channel.listen('EndpointStatusUpdated', handleUpdate);
                                }
                            }
                        }"
                        id="service-card-{{ $service->id }}"
                    >
                        <!-- Cabecera de Tarjeta del Servicio -->
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <div class="flex items-center gap-3">
                                    <h3 class="font-bold text-lg text-brand-dark">
                                        <a href="{{ route('services.show', $service) }}" class="hover:text-brand-primary transition">
                                            {{ $service->name }}
                                        </a>
                                    </h3>
                                    @if (Auth::user()?->isSuperAdmin() && isset($service->user))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            <x-reicon name="user" class="w-3 h-3 text-amber-600" />
                                            {{ $service->user->name }}
                                        </span>
                                    @endif

                                    <!-- Badge reactivo según Alpine status -->
                                    <template x-if="status === 'online'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Online
                                        </span>
                                    </template>
                                    <template x-if="status === 'degraded'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Lento
                                        </span>
                                    </template>
                                    <template x-if="status === 'offline'">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-ping"></span>
                                            Offline
                                        </span>
                                    </template>

                                    <!-- Badge SLA integrado -->
                                    @if(isset($service->sla))
                                        @if($service->sla['status'] === 'Cumple')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                ✓ SLA: Cumple
                                            </span>
                                        @elseif($service->sla['status'] === 'En riesgo')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300 animate-pulse">
                                                ⚠️ SLA: En Riesgo
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                                🚨 SLA: Incumple
                                            </span>
                                        @endif
                                    @endif

                                    <!-- Latencia actual reactiva -->
                                    <template x-if="currentLatency !== null">
                                        <span class="text-xs font-mono font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                            <span x-text="currentLatency + ' ms'"></span>
                                        </span>
                                    </template>
                                </div>
                                <p class="text-xs font-mono text-brand-muted mt-1">{{ $service->url }}</p>
                            </div>

                            <div class="flex items-center gap-5">
                                <div class="text-right">
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Uptime 24h</span>
                                    <p class="text-xl font-black text-brand-dark">{{ $service->uptime_24h }}%</p>
                                </div>

                                <a href="{{ route('services.show', $service) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition" title="Ver métricas avanzadas">
                                    <span>Inspeccionar</span>
                                    <x-reicon name="chevron-right" class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </div>

                        <!-- Panel de Análisis SLA y Presupuesto de Error del Servicio -->
                        @if(isset($service->sla))
                        <div class="bg-slate-50/75 rounded-xl p-4 border border-slate-100 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                            <div>
                                <span class="text-brand-muted font-semibold uppercase tracking-wider block text-[10px]">SLI Disponibilidad (30d)</span>
                                <div class="flex items-baseline gap-1 mt-1">
                                    <span class="text-base font-extrabold text-slate-800">{{ $service->sla['uptime_sli'] }}%</span>
                                    <span class="text-slate-400 text-[11px]">/ Meta: {{ $service->sla['slo_availability_target'] }}%</span>
                                </div>
                            </div>

                            <div>
                                <span class="text-brand-muted font-semibold uppercase tracking-wider block text-[10px]">Presupuesto de Error (Error Budget)</span>
                                <div class="flex items-center gap-2 mt-1">
                                    <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden">
                                        <div 
                                            class="h-full rounded-full transition-all duration-500 {{ $service->sla['error_budget_percentage'] <= 0 ? 'bg-rose-500' : ($service->sla['error_budget_percentage'] <= 25 ? 'bg-amber-500' : 'bg-emerald-500') }}" 
                                            style="width: {{ min(100, max(0, $service->sla['error_budget_percentage'])) }}%;">
                                        </div>
                                    </div>
                                    <span class="font-bold text-slate-700">{{ $service->sla['error_budget_percentage'] }}%</span>
                                </div>
                                <span class="text-[10px] text-slate-400">Reserva de fallos antes de penalización</span>
                            </div>

                            <div>
                                <span class="text-brand-muted font-semibold uppercase tracking-wider block text-[10px]">SLO Rendimiento / Latencia</span>
                                <div class="flex items-baseline gap-1 mt-1">
                                    <span class="text-base font-bold text-slate-800">{{ $service->sla['avg_latency_ms'] }} ms</span>
                                    <span class="text-slate-400 text-[11px]">(Objetivo: &le; {{ $service->sla['slo_latency_target_ms'] }} ms)</span>
                                </div>
                                <span class="text-[10px] text-slate-400">P95: {{ $service->sla['p95_latency_ms'] }} ms</span>
                            </div>

                            <div>
                                <span class="text-brand-muted font-semibold uppercase tracking-wider block text-[10px]">Histórico SLA (Últimos 7 días)</span>
                                <div class="flex items-center gap-1.5 mt-1.5">
                                    @foreach($service->sla_trend as $snapshot)
                                        <div 
                                            class="w-4 h-4 rounded-md flex items-center justify-center text-[9px] font-bold text-white {{ $snapshot['status'] === 'Cumple' ? 'bg-emerald-500' : ($snapshot['status'] === 'En riesgo' ? 'bg-amber-500' : 'bg-rose-500') }}"
                                            title="{{ $snapshot['date'] }}: {{ $snapshot['status'] }} (SLI: {{ $snapshot['uptime_sli'] }}%)">
                                        </div>
                                    @endforeach
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1 block">Evolución diaria continua</span>
                            </div>
                        </div>
                        @endif

                        <!-- Gráfica de Latencia (Chart.js / Contenedor) -->
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-2 font-medium">
                                <span class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-0.5 bg-brand-primary inline-block"></span>
                                    Telemetría de Latencia en Vivo (Últimos 50 registros)
                                </span>
                                <span>Intervalo: {{ $service->formatted_interval }}</span>
                            </div>

                            <div class="h-40 w-full bg-slate-50/50 rounded-xl p-2 border border-slate-100 flex items-center justify-center relative">
                                <canvas 
                                    id="chart-service-{{ $service->id }}" 
                                    class="w-full h-full"
                                ></canvas>
                                <template x-if="data.length === 0">
                                    <span class="absolute text-xs text-slate-400 font-medium">Esperando primeras mediciones de red...</span>
                                </template>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white p-12 text-center rounded-2xl shadow-xs border border-slate-200/80">
                        <div class="max-w-sm mx-auto space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-brand-primary mx-auto flex items-center justify-center">
                                <x-reicon name="chart-square" class="w-7 h-7" />
                            </div>
                            <h4 class="font-bold text-base text-brand-dark">Aún no tienes ningún servicio registrado</h4>
                            <p class="text-xs text-brand-muted">Registra tu primera API o sitio para comenzar a recibir telemetría de latencia en tiempo real.</p>
                            <a href="{{ route('services.index') }}" class="mt-2 inline-flex items-center px-4 py-2 bg-brand-primary text-white font-semibold rounded-xl shadow-md text-xs hover:bg-blue-600 transition">
                                + Crear Mi Primer Endpoint
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

        </div>
    </div>
</x-app-layout>