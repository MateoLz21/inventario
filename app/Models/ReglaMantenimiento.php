<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglaMantenimiento extends Model
{
    protected $table = 'reglas_mantenimiento';

    protected $fillable = [
        'tipo_id',
        'modalidad',
        'frecuencia_meses',
    ];

    protected function casts(): array
    {
        return [
            'frecuencia_meses' => 'integer',
        ];
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoEquipo::class, 'tipo_id');
    }
}
