<div class="mx-auto max-w-2xl">
    @if (session('estado'))
        <div class="mb-4 flex items-start gap-2 rounded-xl border border-success/20 bg-success-soft px-4 py-3 text-sm text-success">
            <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0" />
            {{ session('estado') }}
        </div>
    @endif

    <x-ui.card>
        <div class="flex items-start gap-3 border-b border-line pb-4">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                <x-lucide-key-round class="h-5 w-5" />
            </span>
            <div>
                <h2 class="text-base font-bold text-navy-900">Cambiar contraseña</h2>
                <p class="mt-0.5 text-sm text-ink-500">Usa al menos 8 caracteres. La contraseña actual es obligatoria.</p>
            </div>
        </div>

        <form wire:submit="guardar" class="mt-5 space-y-4">
            <x-ui.input label="Contraseña actual" name="actual" type="password" wire:model="actual"
                        autocomplete="current-password" placeholder="••••••••" />

            <x-ui.input label="Nueva contraseña" name="password" type="password" wire:model="password"
                        autocomplete="new-password" placeholder="Mínimo 8 caracteres" />

            <x-ui.input label="Confirmar nueva contraseña" name="password_confirmation" type="password"
                        wire:model="password_confirmation" autocomplete="new-password" placeholder="Repite la nueva contraseña" />

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-4">
                <x-ui.button :href="route('dashboard')" variant="secondary">Cancelar</x-ui.button>
                <x-ui.button type="submit" icon="save" wire:loading.attr="disabled">
                    <span wire:loading.remove>Guardar contraseña</span>
                    <span wire:loading>Guardando…</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
