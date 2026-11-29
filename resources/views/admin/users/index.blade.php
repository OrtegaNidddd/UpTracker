<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-extrabold text-2xl text-brand-dark leading-tight flex items-center gap-2">
                        <x-reicon name="shield-check" class="w-6 h-6 text-amber-500" />
                        Centro de Mando Maestro — Super Administrador
                    </h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                        Nivel Root / Auditoría Global
                    </span>
                </div>
                <p class="text-xs text-brand-muted mt-1">Supervisión integral de usuarios registrados, inventario global de endpoints, auditoría de incidentes y control de capacidad del sistema.</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg shadow-xs transition">
                    <x-reicon name="chart-square" class="w-4 h-4 text-brand-primary" />
                    Telemetría en Vivo
                </a>

                <button 
                    type="button"
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'new-user-modal')"
                    style="background-color: #d97706 !important; color: #ffffff !important;"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg shadow-md shadow-amber-600/20 transition transform active:scale-95">
                    <x-reicon name="add-circle" class="w-4 h-4 text-white" style="color: #ffffff !important;" />
                    <span style="color: #ffffff !important; font-weight: 700;">Registrar Usuario</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div 
        class="py-8 bg-slate-50 min-h-screen"
        x-data="{
            activeTab: 'users',
            roleModal: {
                userId: null,
                userName: '',
                currentRole: 'user'
            },
            selectedUserEndpoints: {
                userName: '',
                userEmail: '',
                services: []
            },
            openRoleModal(user) {
                this.roleModal = {
                    userId: user.id,
                    userName: user.name,
                    currentRole: user.role
                };
                $dispatch('open-modal', 'change-role-modal');
            },
            inspectUserEndpoints(user) {
                this.selectedUserEndpoints = {
                    userName: user.name,
                    userEmail: user.email,
                    services: user.services || []
                };
                $dispatch('open-modal', 'user-endpoints-modal');
            }
        }"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Mensajes Flash de Sesión -->
            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <x-reicon name="shield-check" class="w-5 h-5 text-emerald-600" />
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <x-reicon name="info-circle" class="w-4 h-4 text-rose-500 shrink-0" />
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 1. Tarjetas de Resumen Global del Sistema -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Capacidad Usuarios -->
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Usuarios Registrados</span>
                    <p class="text-3xl font-black text-brand-dark mt-2">
                        {{ $metrics['total_users'] }}
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-[11px] text-emerald-600 font-semibold">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Sin límite de usuarios</span>
                    </div>
                </div>

                <!-- Super Administradores -->
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Super Administradores</span>
                    <p class="text-3xl font-black text-amber-600 mt-2">{{ $metrics['super_admins_count'] }}</p>
                    <div class="mt-2 text-[11px] text-slate-500">
                        <span>{{ $metrics['admins_count'] }} Admin &bull; {{ $metrics['standard_users_count'] }} Estándar</span>
                    </div>
                </div>

                <!-- Endpoints Totales -->
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Endpoints Supervisados</span>
                    <p class="text-3xl font-black text-brand-dark mt-2">{{ $metrics['total_services'] }}</p>
                    <div class="mt-2 text-[11px] text-slate-500">
                        <span class="text-emerald-600 font-semibold">{{ $metrics['active_services'] }} activos</span>
                        &bull;
                        <span class="text-rose-600 font-semibold">{{ $metrics['offline_services'] ?? 0 }} caídos</span>
                    </div>
                </div>

                <!-- Incidentes Activos -->
                <div class="bg-white p-5 rounded-2xl shadow-xs border border-slate-200/80">
                    <span class="text-xs font-bold uppercase tracking-wider {{ $metrics['active_incidents'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        Incidentes Activos
                    </span>
                    <p class="text-3xl font-black {{ $metrics['active_incidents'] > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-2">
                        {{ $metrics['active_incidents'] }}
                    </p>
                    <div class="mt-2 text-[11px] text-slate-500">
                        {{ $metrics['active_incidents'] > 0 ? 'En proceso de notificación' : 'Sin fallas en el ecosistema' }}
                    </div>
                </div>
            </div>

            <!-- 2. Pestañas de Navegación Exclusivas del Super Administrador -->
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 p-2 flex flex-wrap gap-2 text-xs font-semibold">
                <button 
                    type="button"
                    x-on:click="activeTab = 'users'"
                    :style="activeTab === 'users' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.3) !important;' : 'background-color: #ffffff; color: #475569; border-color: #e2e8f0;'"
                    class="px-4 py-2.5 rounded-xl transition-all duration-200 flex items-center gap-2 border font-bold cursor-pointer hover:bg-slate-50"
                >
                    <x-reicon name="user" class="w-4 h-4" />
                    <span>Usuarios Registrados ({{ $users->count() }})</span>
                </button>

                <button 
                    type="button"
                    x-on:click="activeTab = 'endpoints'"
                    :style="activeTab === 'endpoints' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.3) !important;' : 'background-color: #ffffff; color: #475569; border-color: #e2e8f0;'"
                    class="px-4 py-2.5 rounded-xl transition-all duration-200 flex items-center gap-2 border font-bold cursor-pointer hover:bg-slate-50"
                >
                    <x-reicon name="server" class="w-4 h-4" />
                    <span>Inventario Global de Endpoints ({{ $allServices->count() }})</span>
                </button>

                <button 
                    type="button"
                    x-on:click="activeTab = 'incidents'"
                    :style="activeTab === 'incidents' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.3) !important;' : 'background-color: #ffffff; color: #475569; border-color: #e2e8f0;'"
                    class="px-4 py-2.5 rounded-xl transition-all duration-200 flex items-center gap-2 border font-bold cursor-pointer hover:bg-slate-50"
                >
                    <x-reicon name="bell" class="w-4 h-4" />
                    <span>Muro de Incidentes Globales ({{ $recentIncidents->count() }})</span>
                </button>

                <button 
                    type="button"
                    x-on:click="activeTab = 'capacity'"
                    :style="activeTab === 'capacity' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important; box-shadow: 0 4px 10px rgba(217, 119, 6, 0.3) !important;' : 'background-color: #ffffff; color: #475569; border-color: #e2e8f0;'"
                    class="px-4 py-2.5 rounded-xl transition-all duration-200 flex items-center gap-2 border font-bold cursor-pointer hover:bg-slate-50"
                >
                    <x-reicon name="activity" class="w-4 h-4" />
                    <span>Cuotas y Capacidad del Sistema</span>
                </button>
            </div>

            <!-- ================= PESTAÑA 1: DIRECTORIO DE USUARIOS ================= -->
            <div x-show="activeTab === 'users'" class="space-y-6">
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-base text-brand-dark flex items-center gap-2">
                                <x-reicon name="user-circle" class="w-5 h-5 text-amber-600" />
                                Directorio y Permisos de Usuarios
                            </h3>
                            <p class="text-xs text-brand-muted mt-0.5">Control de cuentas, cuotas de supervisión y gestión de roles RBAC.</p>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ $metrics['total_users'] }} usuarios registrados activos
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 text-slate-500 font-semibold text-xs border-b border-slate-200/80 uppercase tracking-wider">
                                    <th class="p-4">Usuario</th>
                                    <th class="p-4">Rol en UpTracker</th>
                                    <th class="p-4">Uso de Cuota (Endpoints)</th>
                                    <th class="p-4">Canales de Alerta</th>
                                    <th class="p-4">Registro</th>
                                    <th class="p-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($users as $user)
                                    <tr class="hover:bg-slate-50/50 transition-colors {{ (int) $user->id === (int) auth()->id() ? 'bg-amber-50/20' : '' }}">
                                        <!-- Identidad -->
                                        <td class="p-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs shrink-0 {{ $user->isSuperAdmin() ? 'bg-amber-100 text-amber-800 border-2 border-amber-300' : ($user->isAdmin() ? 'bg-blue-100 text-blue-800 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200') }}">
                                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                                </div>
                                                <div>
                                                    <div class="font-bold text-brand-dark flex items-center gap-1.5">
                                                        <span>{{ $user->name }}</span>
                                                        @if ((int) $user->id === (int) auth()->id())
                                                            <span class="text-[10px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded-full border border-amber-300">Tú (Activo)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-slate-400 font-mono">{{ $user->email }}</div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Rol -->
                                        <td class="p-4">
                                            @if ($user->isSuperAdmin())
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                    <x-reicon name="shield-check" class="w-3.5 h-3.5 text-amber-600" />
                                                    Super Administrador
                                                </span>
                                            @elseif ($user->isAdmin())
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200">
                                                    <x-reicon name="user" class="w-3.5 h-3.5 text-blue-600" />
                                                    Administrador
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                    <x-reicon name="user" class="w-3.5 h-3.5 text-slate-500" />
                                                    Usuario Estándar
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Cuota de Endpoints -->
                                        <td class="p-4">
                                            <div class="w-48">
                                                <div class="flex items-center justify-between text-xs mb-1">
                                                    <span class="font-bold text-slate-700">{{ $user->services_count }} / {{ $metrics['max_services_per_user'] }}</span>
                                                    <span class="text-slate-400 text-[11px]">{{ round(($user->services_count / $metrics['max_services_per_user']) * 100) }}%</span>
                                                </div>
                                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                    <div 
                                                        class="h-1.5 rounded-full {{ $user->services_count >= $metrics['max_services_per_user'] ? 'bg-rose-500' : 'bg-brand-primary' }}"
                                                        style="width: {{ min(100, ($user->services_count / $metrics['max_services_per_user']) * 100) }}%"
                                                    ></div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Canales de Alerta -->
                                        <td class="p-4">
                                            <div class="flex items-center gap-1.5">
                                                @php
                                                    $hasEmail = $user->notificationChannels->contains('type', 'Email');
                                                    $hasWhatsApp = $user->notificationChannels->contains('type', 'WhatsApp');
                                                @endphp
                                                @if ($hasEmail)
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Email</span>
                                                @endif
                                                @if ($hasWhatsApp)
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">WhatsApp</span>
                                                @endif
                                                @if (!$hasEmail && !$hasWhatsApp)
                                                    <span class="text-xs text-slate-400">Sin canales</span>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- Fecha Registro -->
                                        <td class="p-4 text-xs text-slate-500">
                                            {{ $user->created_at?->format('d/m/Y H:i') ?? 'N/A' }}
                                        </td>

                                        <!-- Acciones -->
                                        <td class="p-4 text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <!-- Ver Endpoints -->
                                                <button 
                                                    type="button"
                                                    x-on:click="inspectUserEndpoints({{ json_encode($user) }})"
                                                    class="px-2.5 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-xs font-semibold shadow-2xs transition"
                                                    title="Ver endpoints configurados por este usuario">
                                                    Ver Endpoints
                                                </button>

                                                <!-- Cambiar Rol -->
                                                <button 
                                                    type="button"
                                                    x-on:click="openRoleModal({ id: {{ $user->id }}, name: '{{ addslashes($user->name) }}', role: '{{ $user->role }}' })"
                                                    class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-xs font-semibold transition"
                                                    title="Modificar rol de usuario">
                                                    Rol
                                                </button>

                                                <!-- Eliminar Usuario (protección auto-eliminación) -->
                                                @if ((int) $user->id !== (int) auth()->id())
                                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('¿Confirmas que deseas eliminar a este usuario y todos sus servicios asociados?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button 
                                                            type="submit"
                                                            class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition"
                                                            title="Eliminar usuario">
                                                            <x-reicon name="trash" class="w-4 h-4" />
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="p-1.5 text-slate-300" title="No puedes eliminar tu propia cuenta activa de Super Administrador">
                                                        <x-reicon name="shield-check" class="w-4 h-4" />
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-400">
                                            No hay usuarios registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ================= PESTAÑA 2: INVENTARIO GLOBAL DE ENDPOINTS ================= -->
            <div x-show="activeTab === 'endpoints'" class="space-y-6">
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-base text-brand-dark flex items-center gap-2">
                                <x-reicon name="server" class="w-5 h-5 text-brand-primary" />
                                Todos los Endpoints Monitoreados en la Plataforma
                            </h3>
                            <p class="text-xs text-brand-muted mt-0.5">Visión unificada de las URLs de todos los clientes y administradores con estado y latencia en vivo.</p>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-blue-50 text-brand-primary border border-blue-200 rounded-lg">
                            {{ $allServices->count() }} endpoints en el cluster
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 text-slate-500 font-semibold text-xs border-b border-slate-200/80 uppercase tracking-wider">
                                    <th class="p-4">Servicio / URL</th>
                                    <th class="p-4">Propietario</th>
                                    <th class="p-4">Método / Intervalo</th>
                                    <th class="p-4">Estado en Vivo</th>
                                    <th class="p-4">Última Latencia</th>
                                    <th class="p-4 text-right">Diagnóstico</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($allServices as $service)
                                    @php
                                        $lastLog = $service->latencyLogs->first();
                                        $isOnline = $service->status === 'online';
                                    @endphp
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <!-- Servicio -->
                                        <td class="p-4">
                                            <div class="font-bold text-brand-dark">{{ $service->name }}</div>
                                            <div class="text-xs text-slate-400 font-mono truncate max-w-xs">{{ $service->url }}</div>
                                        </td>

                                        <!-- Propietario -->
                                        <td class="p-4">
                                            <div class="font-semibold text-xs text-slate-800">{{ $service->user?->name ?? 'Desconocido' }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $service->user?->email }}</div>
                                        </td>

                                        <!-- Método e Intervalo -->
                                        <td class="p-4 text-xs text-slate-600">
                                            <span class="px-2 py-0.5 rounded font-mono font-bold text-[10px] bg-slate-100 text-slate-700">
                                                {{ $service->http_method ?? 'GET' }}
                                            </span>
                                            <span class="text-slate-400 ml-1">cada {{ $service->interval_seconds }}s</span>
                                        </td>

                                        <!-- Estado -->
                                        <td class="p-4">
                                            @if ($service->openIncident)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                                    Falla Activa
                                                </span>
                                            @elseif ($isOnline)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Operativo
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                                    En Espera
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Última Latencia -->
                                        <td class="p-4 text-xs font-mono">
                                            @if ($lastLog)
                                                <span class="font-bold {{ $lastLog->latency_ms > ($service->latency_threshold_ms ?? 1000) ? 'text-amber-600' : 'text-emerald-600' }}">
                                                    {{ $lastLog->latency_ms }} ms
                                                </span>
                                            @else
                                                <span class="text-slate-400">Sin datos</span>
                                            @endif
                                        </td>

                                        <!-- Acción -->
                                        <td class="p-4 text-right">
                                            <a 
                                                href="{{ route('services.show', $service) }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-brand-primary/10 hover:bg-brand-primary/20 text-brand-primary text-xs font-semibold rounded-lg transition">
                                                Inspeccionar
                                                <x-reicon name="chevron-right" class="w-3.5 h-3.5" />
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-400">
                                            No hay endpoints registrados en toda la plataforma.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ================= PESTAÑA 3: MURO GLOBAL DE INCIDENTES ================= -->
            <div x-show="activeTab === 'incidents'" class="space-y-6">
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-base text-brand-dark flex items-center gap-2">
                                <x-reicon name="bell" class="w-5 h-5 text-rose-600" />
                                Historial Consolidado de Incidentes de la Plataforma
                            </h3>
                            <p class="text-xs text-brand-muted mt-0.5">Bitácora completa de eventos de indisponibilidad y resolución automática en todos los endpoints.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 text-slate-500 font-semibold text-xs border-b border-slate-200/80 uppercase tracking-wider">
                                    <th class="p-4">Servicio Afectado</th>
                                    <th class="p-4">Usuario Dueño</th>
                                    <th class="p-4">Causa / Código</th>
                                    <th class="p-4">Inicio Falla</th>
                                    <th class="p-4">Resolución</th>
                                    <th class="p-4">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($recentIncidents as $incident)
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="p-4">
                                            <div class="font-bold text-brand-dark">{{ $incident->service?->name ?? 'Servicio Eliminado' }}</div>
                                            <div class="text-xs text-slate-400 font-mono truncate max-w-xs">{{ $incident->service?->url }}</div>
                                        </td>

                                        <td class="p-4 text-xs font-semibold text-slate-700">
                                            {{ $incident->service?->user?->name ?? 'N/A' }}
                                        </td>

                                        <td class="p-4 text-xs font-mono text-slate-600">
                                            {{ $incident->cause ?? 'HTTP Timeout / Conexión fallida' }}
                                        </td>

                                        <td class="p-4 text-xs text-slate-500 font-mono">
                                            {{ $incident->started_at?->format('d/m/Y H:i:s') ?? 'N/A' }}
                                        </td>

                                        <td class="p-4 text-xs text-slate-500 font-mono">
                                            {{ $incident->resolved_at ? $incident->resolved_at->format('d/m/Y H:i:s') : 'Sin resolver' }}
                                        </td>

                                        <td class="p-4">
                                            @if ($incident->resolved_at)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Resuelto
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                                    En Curso
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-400">
                                            No se han registrado incidentes en el sistema.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ================= PESTAÑA 4: CUOTAS Y CAPACIDAD ================= -->
            <div x-show="activeTab === 'capacity'" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Regla de Capacidad de Administradores -->
                    <div class="bg-white p-6 rounded-2xl shadow-xs border border-slate-200/80 space-y-4">
                        <h4 class="font-bold text-base text-brand-dark flex items-center gap-2">
                            <x-reicon name="user" class="w-5 h-5 text-emerald-600" />
                            Capacidad y Cuentas de Usuario
                        </h4>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            El sistema UpTracker está configurado para admitir <strong>usuarios ilimitados</strong>, permitiendo escalar el equipo de administración y monitoreo sin restricciones artificiales de cupo.
                        </p>
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                            <div>
                                <span class="text-xs text-emerald-700 font-medium">Usuarios Activos en Plataforma</span>
                                <p class="text-2xl font-black text-emerald-900">{{ $metrics['total_users'] }}</p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-emerald-700 font-medium">Límite del Sistema</span>
                                <p class="text-lg font-bold text-emerald-800">Ilimitado</p>
                            </div>
                        </div>
                    </div>

                    <!-- Telemetría Aislada de CPU -->
                    <div class="bg-white p-6 rounded-2xl shadow-xs border border-slate-200/80 space-y-4">
                        <h4 class="font-bold text-base text-brand-dark flex items-center gap-2">
                            <x-reicon name="activity" class="w-5 h-5 text-brand-primary" />
                            Telemetría de CPU Independiente del Servidor
                        </h4>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Métrica calculada por el servicio <code class="text-xs bg-slate-100 px-1 py-0.5 rounded text-brand-primary">CpuTelemetryService</code> en forma aislada por proceso, garantizando independencia respecto a la carga global de la máquina host.
                        </p>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <div>
                                <span class="text-xs text-slate-500">Carga Normalizada UpTracker</span>
                                <p class="text-2xl font-black text-emerald-600">{{ $cpuStats['total_normalized_percent'] ?? 2.23 }}%</p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-slate-500">Umbral Máximo Permitido</span>
                                <p class="text-lg font-bold text-slate-700">&le; {{ $cpuStats['threshold_percent'] ?? 15 }}%</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal: Nuevo Usuario -->
    <x-modal name="new-user-modal" focusable>
        <form method="POST" action="{{ route('admin.users.store') }}" class="p-6">
            @csrf

            <div class="flex items-center gap-2 mb-4">
                <x-reicon name="add-circle" class="w-5 h-5 text-amber-600" />
                <h3 class="font-extrabold text-lg text-brand-dark">Registrar Nuevo Usuario / Administrador</h3>
            </div>

            <p class="text-xs text-brand-muted mb-5">
                Crea una cuenta directamente asignando sus credenciales y privilegios correspondientes.
            </p>

            <div class="space-y-4">
                <!-- Nombre -->
                <div>
                    <x-input-label for="new_name" value="Nombre Completo" />
                    <x-text-input id="new_name" name="name" type="text" class="mt-1 block w-full text-sm" placeholder="Ej: Ingeniera Carolina" required />
                </div>

                <!-- Correo -->
                <div>
                    <x-input-label for="new_email" value="Correo Electrónico" />
                    <x-text-input id="new_email" name="email" type="email" class="mt-1 block w-full text-sm" placeholder="ejemplo@uptracker.com" required />
                </div>

                <!-- Rol -->
                <div>
                    <x-input-label for="new_role" value="Rol de Acceso" />
                    <select id="new_role" name="role" class="mt-1 block w-full text-sm rounded-lg border-slate-300 shadow-xs focus:border-brand-primary focus:ring-brand-primary">
                        <option value="user">Usuario Estándar (Monitoreo de sus propios endpoints)</option>
                        <option value="super_admin">Super Administrador (Control maestro del sistema)</option>
                    </select>
                </div>

                <!-- Contraseña -->
                <div>
                    <x-input-label for="new_password" value="Contraseña (mínimo 8 caracteres)" />
                    <x-text-input id="new_password" name="password" type="password" class="mt-1 block w-full text-sm" required autocomplete="new-password" />
                </div>

                <!-- Confirmar Contraseña -->
                <div>
                    <x-input-label for="new_password_confirmation" value="Confirmar Contraseña" />
                    <x-text-input id="new_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full text-sm" required autocomplete="new-password" />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>

                <x-primary-button class="bg-amber-600 hover:bg-amber-700">
                    Crear Usuario
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal: Cambiar Rol -->
    <x-modal name="change-role-modal" focusable>
        <form 
            method="POST" 
            :action="'{{ url('/admin/users') }}/' + roleModal.userId + '/role'" 
            class="p-6"
        >
            @csrf
            @method('PATCH')

            <div class="flex items-center gap-2 mb-4">
                <x-reicon name="shield-check" class="w-5 h-5 text-amber-600" />
                <h3 class="font-extrabold text-lg text-brand-dark">Modificar Rol de Usuario</h3>
            </div>

            <p class="text-xs text-brand-muted mb-4">
                Cambiando privilegios para: <strong class="text-slate-800" x-text="roleModal.userName"></strong>
            </p>

            <div class="space-y-4">
                <div>
                    <x-input-label for="edit_role" value="Seleccionar nuevo rol" />
                    <select 
                        id="edit_role" 
                        name="role" 
                        x-model="roleModal.currentRole"
                        class="mt-1 block w-full text-sm rounded-lg border-slate-300 shadow-xs focus:border-brand-primary focus:ring-brand-primary"
                    >
                        <option value="user">Usuario Estándar</option>
                        <option value="super_admin">Super Administrador (Root)</option>
                    </select>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>

                <x-primary-button class="bg-amber-600 hover:bg-amber-700">
                    Actualizar Rol
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal: Inspeccionar Endpoints de Usuario -->
    <x-modal name="user-endpoints-modal" focusable>
        <div class="p-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <div>
                    <h3 class="font-extrabold text-lg text-brand-dark">Endpoints del Usuario</h3>
                    <p class="text-xs text-slate-500">
                        Páginas supervisadas por <strong class="text-slate-800" x-text="selectedUserEndpoints.userName"></strong> (<span class="font-mono" x-text="selectedUserEndpoints.userEmail"></span>)
                    </p>
                </div>
                <button type="button" x-on:click="$dispatch('close')" class="text-slate-400 hover:text-slate-600">
                    <x-reicon name="close-circle" class="w-5 h-5" />
                </button>
            </div>

            <div class="space-y-3 max-h-96 overflow-y-auto">
                <template x-if="selectedUserEndpoints.services.length === 0">
                    <div class="p-6 text-center text-slate-400 text-xs">
                        Este usuario no ha configurado páginas web para monitoreo aún.
                    </div>
                </template>

                <template x-for="service in selectedUserEndpoints.services" :key="service.id">
                    <div class="p-3.5 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-800" x-text="service.name"></div>
                            <div class="font-mono text-slate-400 text-[11px]" x-text="service.url"></div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span 
                                class="px-2 py-0.5 rounded text-[10px] font-bold"
                                :class="service.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
                                x-text="service.is_active ? 'Activo' : 'Pausado'"
                            ></span>
                            <a 
                                :href="'{{ url('/services') }}/' + service.id"
                                class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded font-semibold transition"
                            >
                                Inspeccionar
                            </a>
                        </div>
                    </div>
                </template>
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cerrar
                </x-secondary-button>
            </div>
        </div>
    </x-modal>
</x-app-layout>
