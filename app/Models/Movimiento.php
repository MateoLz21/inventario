<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movimiento extends Model
{
    protected $table = 'movimientos';

    public const TIPOS = [
        'entrega' => 'Entrega',
        'devolucion' => 'Devolución',
        'traslado' => 'Traslado',
        'transferencia' => 'Transferencia',
    ];

    protected $fillable = [
        'folio',
        'tipo',
        'fecha',
        'empresa_id',
        'empresa_destino_id',
        'empleado_id',
        'area_id',
        'ubicacion_id',
        'observaciones',
        'acta_firmada',
        'fecha_firma',
        'observaciones_firma',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'acta_firmada' => 'boolean',
            'fecha_firma' => 'date',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function empresaDestino(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_destino_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(MovimientoDetalle::class);
    }

    public function asignacionesEntrega(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'movimiento_entrega_id');
    }

    public function asignacionesDevolucion(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'movimiento_devolucion_id');
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst($this->tipo);
    }

    public function estaFirmada(): bool
    {
        return (bool) $this->acta_firmada;
    }
}
