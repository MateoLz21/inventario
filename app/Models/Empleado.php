<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empleado extends Model
{
    protected $table = 'empleados';

    protected $fillable = [
        'empresa_id',
        'area_id',
        'nombres',
        'documento',
        'email',
        'telefono',
        'domicilio',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class, 'responsable_id');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class)->latest('fecha_entrega')->latest('id');
    }

    public function asignacionesAbiertas(): HasMany
    {
        return $this->hasMany(Asignacion::class)
            ->whereNull('movimiento_devolucion_id')
            ->latest('fecha_entrega');
    }
}
