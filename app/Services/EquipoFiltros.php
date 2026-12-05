<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class EquipoFiltros
{
    public const CAMPOS = [
        'empresa_id',
        'tipo_id',
        'area_id',
        'ubicacion_id',
        'responsable_id',
        'estado',
        'condicion',
        'modalidad',
        'lleva_mantenimiento',
        'buscar',
    ];

    public static function aplicar(Builder $query, array $filtros): Builder
    {
        return $query
            ->when($filtros['empresa_id'] ?? null, fn (Builder $q, $valor) => $q->where('empresa_id', $valor))
            ->when($filtros['tipo_id'] ?? null, fn (Builder $q, $valor) => $q->where('tipo_id', $valor))
            ->when($filtros['area_id'] ?? null, fn (Builder $q, $valor) => $q->where('area_id', $valor))
            ->when($filtros['ubicacion_id'] ?? null, fn (Builder $q, $valor) => $q->where('ubicacion_id', $valor))
            ->when($filtros['responsable_id'] ?? null, fn (Builder $q, $valor) => $q->where('responsable_id', $valor))
            ->when($filtros['condicion'] ?? null, fn (Builder $q, $valor) => $q->where('condicion', $valor))
            ->when($filtros['modalidad'] ?? null, fn (Builder $q, $valor) => $q->where('modalidad', $valor))
            ->when(array_key_exists('lleva_mantenimiento', $filtros) && $filtros['lleva_mantenimiento'] !== null && $filtros['lleva_mantenimiento'] !== '', function (Builder $q) use ($filtros) {
                $q->where('lleva_mantenimiento', filter_var($filtros['lleva_mantenimiento'], FILTER_VALIDATE_BOOLEAN));
            })
            ->when($filtros['estado'] ?? null, fn (Builder $q, $valor) => $q->where('estado', $valor))
            ->when(! ($filtros['estado'] ?? null), fn (Builder $q) => $q->where('estado', '!=', 'descartado'))
            ->when($filtros['buscar'] ?? null, function (Builder $q, $texto) {
                $texto = trim((string) $texto);

                $q->where(function (Builder $q) use ($texto) {
                    $q->where('codigo', 'like', '%'.$texto.'%')
                        ->orWhere('serie', 'like', '%'.$texto.'%')
                        ->orWhere('marca', 'like', '%'.$texto.'%')
                        ->orWhere('modelo', 'like', '%'.$texto.'%')
                        ->orWhere('caracteristicas', 'like', '%'.$texto.'%')
                        ->orWhereHas('responsable', fn (Builder $q) => $q->where('nombres', 'like', '%'.$texto.'%'))
                        ->orWhereHas('area', fn (Builder $q) => $q->where('nombre', 'like', '%'.$texto.'%'))
                        ->orWhereHas('ubicacion', fn (Builder $q) => $q->where('nombre', 'like', '%'.$texto.'%'))
                        ->orWhereHas('empresa', fn (Builder $q) => $q->where('nombre', 'like', '%'.$texto.'%'));
                });
            });
    }
}
