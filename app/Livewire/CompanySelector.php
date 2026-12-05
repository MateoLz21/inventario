<?php

namespace App\Livewire;

use App\Models\Empresa;
use App\Services\EmpresaActiva;
use Livewire\Attributes\On;
use Livewire\Component;

class CompanySelector extends Component
{
    public string $empresaId = '';

    public function mount(): void
    {
        $this->empresaId = (string) (app(EmpresaActiva::class)->id() ?? '');
    }

    #[On('empresa-actualizada')]
    public function sincronizar(): void
    {
        $this->empresaId = (string) (app(EmpresaActiva::class)->id() ?? '');
    }

    public function updatedEmpresaId(): void
    {
        $id = $this->empresaId === '' ? null : (int) $this->empresaId;

        app(EmpresaActiva::class)->establecer($id);
        $this->dispatch('empresa-actualizada');
    }

    public function render()
    {
        return view('livewire.company-selector', [
            'empresas' => Empresa::query()->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }
}
