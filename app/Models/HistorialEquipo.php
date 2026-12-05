<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEquipo extends Model
{
    protected $table = 'historial_equipo';

    public const EVENTOS = [
        'alta' => 'Alta',
        'edicion' => 'Edición',
        'entrega' => 'Entrega',
        'devolucion' => 'Devolución',
        'mantenimiento' => 'Mantenimiento',
        'cambio_pieza' => 'Cambio de pieza',
        'pieza_instalada' => 'Pieza instalada',
        'pieza_retirada' => 'Pieza retirada',
        'cambio_estado' => 'Cambio de estado',
        'transferencia' => 'Transferencia',
        'cambio_codigo' => 'Cambio de código',
        'ticket' => 'Etiqueta impresa',
        'baja' => 'Baja',
    ];

    protected $fillable = [
        'equipo_id',
        'evento',
        'detalle',
        'referencia_tipo',
        'referencia_id',
        'fecha_evento',
    ];

    protected function casts(): array
    {
        return [
            'fecha_evento' => 'datetime',
        ];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public static function labelEvento(string $evento): string
    {
        return self::EVENTOS[$evento] ?? ucfirst($evento);
    }
}
