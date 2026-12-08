<?php

namespace App\Livewire\Equipos;

use App\Models\Equipo;
use App\Services\EquipoService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class FichaEquipo extends Component
{
    public Equipo $equipo;

    public bool $showBaja = false;

    public string $motivoBaja = '';

    public ?string $error = null;

    public function mount(Equipo $equipo): void
    {
        $this->equipo = $equipo;
    }

    public function abrirBaja(): void
    {
        $this->motivoBaja = '';
        $this->error = null;
        $this->resetValidation();
        $this->showBaja = true;
    }

    public function cerrarBaja(): void
    {
        $this->showBaja = false;
        $this->error = null;
        $this->resetValidation();
    }

    public function confirmarBaja(): void
    {
        $this->motivoBaja = trim($this->motivoBaja);

        $this->validate([
            'motivoBaja' => ['required', 'string', 'max:255'],
        ], [
            'motivoBaja.required' => 'Indica el motivo de la baja.',
        ]);

        try {
            app(EquipoService::class)->darDeBaja($this->equipo, $this->motivoBaja);
        } catch (ValidationException $excepcion) {
            $this->setErrorBag($excepcion->errors());
            $this->error = 'No se pudo dar de baja el equipo.';

            return;
        }

        session()->flash('mensaje', 'Equipo dado de baja correctamente.');

        $this->redirectRoute('equipos.index', navigate: true);
    }

    public function render()
    {
        $this->equipo->loadMissing([
            'empresa',
            'tipo',
            'area',
            'ubicacion',
            'responsable',
            'equipoPadre.tipo',
            'perifericos.tipo',
            'perifericos.responsable',
            'historial',
            'codigos',
            'mantenimientoPendiente',
            'ticketsImpresos',
        ]);

        return view('livewire.equipos.ficha-equipo')->layout('layouts.app', [
            'title' => 'Ficha '.$this->equipo->codigo,
            'subtitle' => ($this->equipo->tipo?->nombre ?? 'Equipo').' · '.($this->equipo->empresa?->nombre ?? ''),
        ]);
    }
}
