<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuracion';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'clave',
        'valor',
    ];

    public static function valor(string $clave, mixed $default = null): mixed
    {
        return static::query()->whereKey($clave)->value('valor') ?? $default;
    }
}
