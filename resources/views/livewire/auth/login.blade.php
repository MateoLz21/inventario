<div class="min-h-screen lg:grid lg:grid-cols-[1.05fr_1fr]">
    <section class="relative hidden overflow-hidden bg-navy-900 p-10 lg:flex lg:flex-col lg:justify-between xl:p-14">
        <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-info/20 blur-3xl"></div>

        <div class="relative">
            <div class="flex items-center gap-3">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-white/10 text-white ring-1 ring-white/15">
                    <x-lucide-server class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-bold text-white">Inventario TI</p>
                    <p class="text-xs text-white/50">ISOS GROUP · ALLINQODE · ISOS INGENIERIA</p>
                </div>
            </div>

            <h1 class="mt-14 max-w-md text-4xl font-bold leading-tight tracking-tight text-white xl:text-5xl">
                Todo el equipamiento de TI, ordenado en un solo lugar.
            </h1>
            <p class="mt-5 max-w-md text-base leading-relaxed text-white/60">
                Inventario, entregas, mantenimiento, etiquetas y hoja de vida por equipo.
                Con trazabilidad completa para las tres empresas.
            </p>

            <ul class="mt-10 space-y-4">
                @foreach ([
                    ['icon' => 'monitor', 'texto' => 'Inventario por empresa, área, responsable y ubicación'],
                    ['icon' => 'calendar-check', 'texto' => 'Mantenimiento programado con calendario y recordatorios'],
                    ['icon' => 'tag', 'texto' => 'Etiquetas 3 × 1 cm y 5 × 3 cm en hojas A4'],
                    ['icon' => 'arrow-left-right', 'texto' => 'Entregas, devoluciones y transferencias con acta'],
                ] as $punto)
                    <li class="flex items-start gap-3 text-sm text-white/70">
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white/8 text-brand-100 ring-1 ring-white/10">
                            <x-dynamic-component :component="'lucide-' . $punto['icon']" class="h-4 w-4" />
                        </span>
                        {{ $punto['texto'] }}
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="relative mt-10 flex flex-wrap gap-2">
            @foreach (['ISOS GROUP', 'ALLINQODE', 'ISOS INGENIERIA'] as $nombre)
                <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-white/60">
                    {{ $nombre }}
                </span>
            @endforeach
        </div>
    </section>

    <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="grid h-11 w-11 place-items-center rounded-2xl bg-navy-900 text-white">
                    <x-lucide-server class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-sm font-bold text-navy-900">Inventario TI</p>
                    <p class="text-xs text-ink-500">ISOS GROUP · ALLINQODE · ISOS INGENIERIA</p>
                </div>
            </div>

            <div class="rounded-3xl border border-line bg-surface p-6 shadow-card sm:p-8">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100 px-2.5 py-1 text-xs font-semibold text-brand-700">
                    <x-lucide-shield-check class="h-3.5 w-3.5" />
                    Acceso restringido
                </span>
                <h2 class="mt-4 text-2xl font-bold tracking-tight text-navy-900">Iniciar sesión</h2>
                <p class="mt-1 text-sm text-ink-500">Ingresa con la cuenta del administrador general de TI.</p>

                @if (session('estado'))
                    <div class="mt-4 rounded-xl border border-info/20 bg-info-soft px-3.5 py-2.5 text-sm text-info">
                        {{ session('estado') }}
                    </div>
                @endif

                <form wire:submit="entrar" class="mt-6 space-y-4">
                    <div>
                        <label for="email" class="label">Correo electrónico</label>
                        <div class="relative">
                            <x-lucide-mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                            <input id="email" type="email" wire:model="email" autocomplete="username" autofocus
                                   placeholder="admin@isosgroupsac.com"
                                   class="field pl-10 @error('email') field-error @enderror">
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ ver: false }">
                        <label for="password" class="label">Contraseña</label>
                        <div class="relative">
                            <x-lucide-lock-keyhole class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                            <input id="password" x-bind:type="ver ? 'text' : 'password'" wire:model="password"
                                   autocomplete="current-password" placeholder="••••••••"
                                   class="field px-10 @error('password') field-error @enderror">
                            <button type="button" @click="ver = ! ver"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1 text-ink-400 hover:text-ink-700">
                                <x-lucide-eye x-show="! ver" class="h-4 w-4" />
                                <x-lucide-eye-off x-show="ver" x-cloak class="h-4 w-4" />
                                <span class="sr-only">Mostrar u ocultar contraseña</span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-500">
                        <input type="checkbox" wire:model="remember"
                               class="h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-600/30">
                        Mantener la sesión en este equipo
                    </label>

                    <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-brand-700/10 transition hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-600/20 disabled:opacity-60"
                            wire:loading.attr="disabled">
                        <x-lucide-log-in class="h-4 w-4" wire:loading.remove />
                        <x-lucide-loader-circle class="h-4 w-4 animate-spin" wire:loading />
                        <span wire:loading.remove>Ingresar al sistema</span>
                        <span wire:loading>Validando acceso…</span>
                    </button>
                </form>

                <p class="mt-6 border-t border-line pt-4 text-center text-xs text-ink-400">
                    La sesión se cierra automáticamente tras {{ config('inventario.inactividad_minutos') }} minutos de inactividad.
                </p>
            </div>

            <p class="mt-6 text-center text-xs text-ink-400">
                Sistema interno de inventario y mantenimiento · {{ date('Y') }}
            </p>
        </div>
    </section>
</div>
