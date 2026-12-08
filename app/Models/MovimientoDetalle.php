<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoDetalle extends Model
{
    protected $table = 'movimiento_detalle';

    protected $fillable = [
        'movimiento_id',
        'equipo_id',
        'condicion',
        'observacion',
        'codigo_anterior',
        'codigo_nuevo',
    ];

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}
