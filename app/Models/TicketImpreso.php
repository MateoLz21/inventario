<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketImpreso extends Model
{
    protected $table = 'tickets_impresos';

    protected $fillable = [
        'equipo_id',
        'formato',
        'codigo_impreso',
        'fecha_ticket',
        'fecha_mant_programado',
        'fecha_mant_proximo',
        'motivo_reimpresion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ticket' => 'date',
            'fecha_mant_programado' => 'date',
            'fecha_mant_proximo' => 'date',
        ];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}
