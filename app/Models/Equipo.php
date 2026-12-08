<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Equipo extends Model
{
    protected $table = 'equipos';

    protected $fillable = [
        'codigo',
        'empresa_id',
        'tipo_id',
        'marca',
        'modelo',
        'caracteristicas',
        'serie',
        'modalidad',
        'estado',
        'condicion',
        'descripcion_defecto',
        'area_id',
        'ubicacion_id',
        'responsable_id',
        'equipo_padre_id',
        'lleva_mantenimiento',
        'frecuencia_meses',
        'fecha_alta',
        'fecha_baja',
        'motivo_baja',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'lleva_mantenimiento' => 'boolean',
            'frecuencia_meses' => 'integer',
            'fecha_alta' => 'date',
            'fecha_baja' => 'date',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoEquipo::class, 'tipo_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'responsable_id');
    }

    public function equipoPadre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'equipo_padre_id');
    }

    public function perifericos(): HasMany
    {
        return $this->hasMany(self::class, 'equipo_padre_id')->orderBy('codigo');
    }

    public function codigos(): HasMany
    {
        return $this->hasMany(EquipoCodigo::class)->latest('vigente_desde');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialEquipo::class)->latest('fecha_evento')->latest('id');
    }

    public function mantenimientosProgramados(): HasMany
    {
        return $this->hasMany(MantenimientoProgramado::class);
    }

    public function mantenimientoPendiente(): HasOne
    {
        return $this->hasOne(MantenimientoProgramado::class)
            ->where('estado', 'pendiente')
            ->orderBy('fecha_programada');
    }

    public function ticketsImpresos(): HasMany
    {
        return $this->hasMany(TicketImpreso::class)->latest('fecha_ticket')->latest('id');
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class)->latest('fecha_entrega')->latest('id');
    }

    public function asignacionAbierta(): HasOne
    {
        return $this->hasOne(Asignacion::class)->whereNull('movimiento_devolucion_id');
    }

    public function movimientosDetalle(): HasMany
    {
        return $this->hasMany(MovimientoDetalle::class);
    }

    public function esPeriferico(): bool
    {
        return (bool) $this->tipo?->es_periferico;
    }

    public function estaDescartado(): bool
    {
        return $this->estado === 'descartado';
    }

    public function esPrincipal(): bool
    {
        return in_array($this->tipo?->prefijo, ['PC', 'LAP'], true);
    }
}
