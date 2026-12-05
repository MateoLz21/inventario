<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipoCodigo extends Model
{
    protected $table = 'equipo_codigos';

    protected $fillable = [
        'equipo_id',
        'codigo',
        'vigente_desde',
        'vigente_hasta',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}
