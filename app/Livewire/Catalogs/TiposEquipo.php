<?php

namespace App\Livewire\Catalogs;

use App\Models\TipoEquipo;
use Illuminate\Validation\Rule;
use Livewire\Component;

class TiposEquipo extends Component
{
    public string $buscar = '';

    public string $categoriaFiltro = '';

    public bool $showModal = false;

    public ?int $editandoId = null;

    public string $prefijo = '';

    public string $nombre = '';

    public string $categoria = 'computo';

    public bool $esPeriferico = false;

    public string $formatoTicket = 'grande';

    public bool $llevaMantenimiento = false;

    public ?string $mensaje = null;

    public ?string $error = null;

    public function abrirCrear(): void
    {
        $this->reset(['editandoId', 'prefijo', 'nombre', 'mensaje', 'error']);
        $this->categoria = 'computo';
        $this->esPeriferico = false;
        $this->formatoTicket = 'grande';
        $this->llevaMantenimiento = false;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function abrirEditar(int $id): void
    {
        $tipo = TipoEquipo::query()->findOrFail($id);

        $this->reset(['mensaje', 'error']);
        $this->resetValidation();
        $this->editandoId = $tipo->id;
        $this->prefijo = $tipo->prefijo;
        $this->nombre = $tipo->nombre;
        $this->categoria = $tipo->categoria;
        $this->esPeriferico = $tipo->es_periferico;
        $this->formatoTicket = $tipo->formato_ticket;
        $this->llevaMantenimiento = $tipo->lleva_mantenimiento;
        $this->showModal = true;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        $this->prefijo = strtoupper(trim($this->prefijo));
        $this->nombre = trim($this->nombre);

        $this->validate([
            'prefijo' => ['required', 'string', 'max:3', Rule::unique('tipos_equipo', 'prefijo')->ignore($this->editandoId)],
            'nombre' => ['required', 'string', 'max:60', Rule::unique('tipos_equipo', 'nombre')->ignore($this->editandoId)],
            'categoria' => ['required', 'in:computo,periferico,energia,red,otro'],
            'formatoTicket' => ['required', 'in:pequeno,grande'],
            'esPeriferico' => ['boolean'],
            'llevaMantenimiento' => ['boolean'],
        ], [
            'prefijo.required' => 'Escribe el prefijo del código.',
            'prefijo.max' => 'El prefijo admite máximo 3 caracteres.',
            'prefijo.unique' => 'Ya existe un tipo con ese prefijo.',
            'nombre.required' => 'Escribe el nombre del tipo.',
            'nombre.unique' => 'Ya existe un tipo con ese nombre.',
            'categoria.required' => 'Selecciona la categoría.',
        ]);

        $datos = [
            'prefijo' => $this->prefijo,
            'nombre' => $this->nombre,
            'categoria' => $this->categoria,
            'es_periferico' => $this->esPeriferico,
            'formato_ticket' => $this->formatoTicket,
            'lleva_mantenimiento' => $this->llevaMantenimiento,
        ];

        if ($this->editandoId) {
            TipoEquipo::query()->findOrFail($this->editandoId)->update($datos);
            $this->mensaje = 'Tipo de equipo actualizado correctamente.';
        } else {
            TipoEquipo::query()->create($datos);
            $this->mensaje = 'Tipo de equipo creado correctamente.';
        }

        $this->showModal = false;
    }

    public function eliminar(int $id): void
    {
        $tipo = TipoEquipo::query()->withCount(['reglasMantenimiento', 'equipos'])->findOrFail($id);

        if ($tipo->equipos_count > 0) {
            $this->error = 'No se puede eliminar: el tipo tiene equipos registrados.';

            return;
        }

        if ($tipo->reglas_mantenimiento_count > 0) {
            $this->error = 'No se puede eliminar: el tipo tiene reglas de mantenimiento. Elimina primero sus reglas.';

            return;
        }

        $tipo->delete();
        $this->mensaje = 'Tipo de equipo eliminado.';
    }

    public function render()
    {
        $tipos = TipoEquipo::query()
            ->withCount('reglasMantenimiento')
            ->when($this->categoriaFiltro !== '', fn ($query) => $query->where('categoria', $this->categoriaFiltro))
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.trim($this->buscar).'%';
                $query->where(fn ($sub) => $sub->where('nombre', 'like', $texto)->orWhere('prefijo', 'like', $texto));
            })
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get();

        return view('livewire.catalogs.tipos-equipo', [
            'tipos' => $tipos,
            'categorias' => [
                'computo' => 'Cómputo',
                'periferico' => 'Periférico',
                'energia' => 'Energía',
                'red' => 'Red',
                'otro' => 'Otro',
            ],
        ])->layout('layouts.app', [
            'title' => 'Tipos de equipo',
            'subtitle' => 'Prefijos de código, categorías y formato de etiqueta',
        ]);
    }
}
