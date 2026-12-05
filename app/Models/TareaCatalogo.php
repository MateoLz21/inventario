<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TareaCatalogo extends Model
{
    protected $table = 'tareas_catalogo';

    protected $fillable = [
        'nombre',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}
