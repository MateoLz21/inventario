<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoEquipo extends Model
{
    protected $table = 'tipos_equipo';

    protected $fillable = [
        'prefijo',
        'nombre',
        'categoria',
        'es_periferico',
        'formato_ticket',
        'lleva_mantenimiento',
    ];

    protected function casts(): array
    {
        return [
            'es_periferico' => 'boolean',
            'lleva_mantenimiento' => 'boolean',
        ];
    }

    public function reglasMantenimiento(): HasMany
    {
        return $this->hasMany(ReglaMantenimiento::class, 'tipo_id');
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class, 'tipo_id');
    }
}
