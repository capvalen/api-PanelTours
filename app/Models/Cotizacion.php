<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Cotizacion extends Model
{
    use HasFactory;

    protected $table = 'cotizacion';

    protected $fillable = [
        'venta_id',
        'usuario_id',
        'cliente_id',
        'vendedor_id',
        'fecha',
        'adults',
        'kids',
        'cuantas_personas',
        'departamento_id',
        'temporada_id',
        'ciudad',
        'fecha_inicio',
        'hora_inicio',
        'fecha_fin',
        'costo',
        'descuento',
        'motivo_descuento',
        'hora',
        'precio',
        'precio_adultos',
        'precio_kids',
        'adelanto',
        'estado',
        'nacionalidad',
        'ruta',
        'punto_recojo',
        'servicios',
        'incluye',
        'no_incluye',
        'compartido',
        'activo',
    ];

    protected $casts = [
        'costo' => 'decimal:2',
        'descuento' => 'decimal:2',
        'precio' => 'decimal:2',
        'precio_adultos' => 'decimal:2',
        'precio_kids' => 'decimal:2',
        'adelanto' => 'decimal:2',
        'fecha' => 'datetime',
        'fecha_inicio' => 'date:Y-m-d',
        'hora_inicio' => 'datetime:H:i',
        'fecha_fin' => 'date:Y-m-d',
        'adults' => 'integer',
        'kids' => 'integer',
        'cuantas_personas' => 'integer',
        'temporada_id' => 'integer',
        'vendedor_id' => 'integer',
        'venta_id' => 'integer',
        'servicios' => 'array',
        'incluye' => 'array',
        'no_incluye' => 'array',
        'activo' => 'boolean',
    ];

    protected $with = ['cliente', 'usuario', 'vendedor'];

    protected static function booted()
    {
        static::addGlobalScope('activo', function (Builder $builder) {
            $builder->where('activo', 1);
        });
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class)->select(['id', 'ruc', 'razon_social', 'dni', 'nombres', 'apellidos', 'celular', 'nacionalidad']);
    }

    public function vendedor()
    {
        return $this->belongsTo(Proveedor::class, 'vendedor_id');
    }

    public function venta()
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class);
    }

    public function items()
    {
        return $this->hasMany(CotizacionItem::class);
    }
}
