<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asignacion extends Model
{
    protected $table = 'asignaciones';

    protected $fillable = [
        'equipo_id',
        'empleado_id',
        'movimiento_entrega_id',
        'movimiento_devolucion_id',
        'fecha_entrega',
        'fecha_devolucion',
        'acepta_defecto',
        'nota_condicion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
            'fecha_devolucion' => 'date',
            'acepta_defecto' => 'boolean',
        ];
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->whereNull('movimiento_devolucion_id');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function movimientoEntrega(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'movimiento_entrega_id');
    }

    public function movimientoDevolucion(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'movimiento_devolucion_id');
    }

    public function estaAbierta(): bool
    {
        return $this->movimiento_devolucion_id === null;
    }

    public function diasPendientes(): int
    {
        return (int) $this->fecha_entrega->diffInDays(today());
    }
}
