<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MantenimientoProgramado extends Model
{
    protected $table = 'mantenimientos_programados';

    protected $fillable = [
        'equipo_id',
        'fecha_sugerida',
        'fecha_programada',
        'fecha_proxima',
        'frecuencia_meses',
        'ajustada_manual',
        'estado',
        'mantenimiento_id',
        'motivo_cambio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_sugerida' => 'date',
            'fecha_programada' => 'date',
            'fecha_proxima' => 'date',
            'frecuencia_meses' => 'integer',
            'ajustada_manual' => 'boolean',
        ];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public function estaVencido(): bool
    {
        return $this->estado === 'pendiente' && $this->fecha_programada->lt(today());
    }
}
