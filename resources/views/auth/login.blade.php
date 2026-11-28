<x-guest-layout>
    <!-- Card Header -->
    <div class="mb-6">
        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-brand-primary/10 border border-brand-primary/20 text-brand-primary text-xs font-semibold mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-brand-primary animate-pulse"></span>
            Acceso a la plataforma
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight text-brand-dark">Iniciar Sesión</h1>
        <p class="text-sm text-brand-muted mt-1">Ingresa tus credenciales para supervisar tus servicios.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Selector de Rol de Acceso -->
        <div x-data="{ selectedRole: '{{ old('role', 'user') }}' }" class="mb-4">
            <label class="block font-medium text-xs uppercase tracking-wider text-slate-600 mb-2">
                {{ __('Tipo de Cuenta / Rol de Acceso') }}
            </label>
            <div class="grid grid-cols-2 gap-3">
                <!-- Opción Usuario -->
                <label 
                    class="relative flex flex-col items-center justify-center p-3 rounded-xl border-2 cursor-pointer transition-all text-center select-none"
                    :class="selectedRole === 'user' 
                        ? 'border-brand-primary bg-brand-primary/5 text-brand-dark shadow-xs ring-2 ring-brand-primary/20' 
                        : 'border-slate-200 hover:border-slate-300 bg-white text-slate-500'"
                >
                    <input 
                        type="radio" 
                        name="role" 
                        value="user" 
                        x-model="selectedRole" 
                        class="sr-only"
                    >
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-1.5 transition-colors"
                         :class="selectedRole === 'user' ? 'bg-brand-primary text-white' : 'bg-slate-100 text-slate-500'">
                        <x-reicon name="user" class="w-4 h-4" />
                    </div>
                    <span class="text-xs font-bold leading-tight">Usuario</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">Mis Servicios</span>
                </label>

                <!-- Opción Super Admin -->
                <label 
                    class="relative flex flex-col items-center justify-center p-3 rounded-xl border-2 cursor-pointer transition-all text-center select-none"
                    :class="selectedRole === 'super_admin' 
                        ? 'border-amber-500 bg-amber-500/10 text-amber-950 shadow-xs ring-2 ring-amber-500/20' 
                        : 'border-slate-200 hover:border-slate-300 bg-white text-slate-500'"
                >
                    <input 
                        type="radio" 
                        name="role" 
                        value="super_admin" 
                        x-model="selectedRole" 
                        class="sr-only"
                    >
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-1.5 transition-colors"
                         :class="selectedRole === 'super_admin' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-500'">
                        <x-reicon name="shield-check" class="w-4 h-4" />
                    </div>
                    <span class="text-xs font-bold leading-tight">Super Admin</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">Control Maestro</span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
        </div>

        <!-- Email Address -->
        <div>
            <label for="email" class="block font-medium text-xs uppercase tracking-wider text-slate-600 mb-1.5">
                {{ __('Correo electrónico') }}
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-reicon name="envelope" class="w-4 h-4" />
                </div>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="tu@empresa.com"
                       class="block w-full pl-10 pr-3.5 py-2.5 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-200 focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 rounded-xl text-sm text-brand-dark placeholder-slate-400 transition-all shadow-sm" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block font-medium text-xs uppercase tracking-wider text-slate-600">
                    {{ __('Contraseña') }}
                </label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-brand-primary hover:underline transition-colors" href="{{ route('password.request') }}">
                        {{ __('¿Olvidaste tu contraseña?') }}
                    </a>
                @endif
            </div>

            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <x-reicon name="lock-password" class="w-4 h-4" />
                </div>
                <input :type="showPassword ? 'text' : 'password'"
                       id="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••"
                       class="block w-full pl-10 pr-10 py-2.5 bg-slate-50/60 hover:bg-white focus:bg-white border border-slate-200 focus:border-brand-primary focus:ring-4 focus:ring-brand-primary/10 rounded-xl text-sm text-brand-dark placeholder-slate-400 transition-all shadow-sm" />

                <!-- Toggle Password Visibility Button -->
                <button type="button"
                        @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none transition-colors"
                        tabindex="-1"
                        :title="showPassword ? 'Ocultar contraseña' : 'Ver contraseña'">
                    <x-reicon name="eye" x-show="!showPassword" class="w-4 h-4" />
                    <x-reicon name="eye-closed" x-show="showPassword" x-cloak class="w-4 h-4" />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Remember Me -->
        <div class="pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                <input id="remember_me"
                       type="checkbox"
                       class="w-4 h-4 rounded border-slate-300 text-brand-primary shadow-sm focus:ring-brand-primary/20 focus:ring-2 cursor-pointer transition"
                       name="remember">
                <span class="ms-2.5 text-xs font-medium text-slate-600">{{ __('Mantener sesión iniciada') }}</span>
            </label>
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 bg-brand-primary hover:bg-blue-600 active:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-md shadow-brand-primary/25 hover:shadow-lg hover:shadow-brand-primary/30 transition-all duration-200 transform active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-brand-primary/20">
                <span>{{ __('Iniciar Sesión') }}</span>
                <x-reicon name="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5" />
            </button>
        </div>

        <!-- Register Link -->
        @if (Route::has('register'))
            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-brand-muted">
                ¿Aún no tienes una cuenta?
                <a href="{{ route('register') }}" class="font-semibold text-brand-primary hover:underline ml-1">
                    Regístrate aquí
                </a>
            </div>
        @endif
    </form>
</x-guest-layout>
