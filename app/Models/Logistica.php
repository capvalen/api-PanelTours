<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Logistica extends Model
{
    use HasFactory;

    protected $table = 'logistica';

    protected $fillable = [
        'fecha',
        'titulo',
        'estado',
        'destino',
        'usuario_id',
        'hora',
        'lugar',
        'guia_id',
        'vehiculo_id',
        'agencia_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'hora' => 'string',
    ];

    /**
     * Genera las comisiones de los vendedores (10%) al finalizar la logística.
     * Las comisiones de guía y vehículo ya NO se generan aquí: se crean con
     * monto 0 al asignarlos (ver asegurarComision).
     */
    public function generarComisiones($monto = null)
    {
        $ventas = $this->ventas()->get();

        // Comisión del 10% para cada vendedor (proveedor) de las ventas de la logística
        $ventasPorVendedor = $ventas->filter(fn ($v) => !empty($v->vendedor_id))->groupBy('vendedor_id');
        foreach ($ventasPorVendedor as $vendedorId => $ventasVendedor) {
            $this->crearComision(
                $vendedorId,
                'App\Models\Proveedor',
                $ventasVendedor->sum('precio'),
                $ventasVendedor->sum('cuantas_personas')
            );
        }
    }

    /**
     * Crea (si no existe) la comisión de un guía o vehículo con monto 0.
     * El monto se define luego manualmente desde el detalle de logística.
     */
    public function asegurarComision($comisionableId, $comisionableType)
    {
        $comision = $this->comisionesActivas($comisionableId, $comisionableType)->first();

        if ($comision) {
            return $comision;
        }

        $ventas = $this->ventas()->get();

        return Comision::create([
            'fecha' => $this->fecha,
            'logistica_id' => $this->id,
            'cant_personas' => $ventas->sum('cuantas_personas'),
            'monto' => 0,
            'estado_pago' => 'pendiente',
            'observaciones' => $this->titulo,
            'comisionable_id' => $comisionableId,
            'comisionable_type' => $comisionableType,
            'activo' => true,
        ]);
    }

    /**
     * Desactiva la comisión asociada a un guía o vehículo retirado.
     */
    public function desactivarComision($comisionableId, $comisionableType)
    {
        $this->comisionesActivas($comisionableId, $comisionableType)->update(['activo' => 0]);
    }

    protected function comisionesActivas($comisionableId, $comisionableType)
    {
        return Comision::where('logistica_id', $this->id)
            ->where('comisionable_id', $comisionableId)
            ->where('comisionable_type', $comisionableType);
    }

    protected function crearComision($comisionableId, $comisionableType, $totalPrecio, $totalPersonas)
    {
        $existe = $this->comisionesActivas($comisionableId, $comisionableType)->where('activo', 1)->exists();

        if ($existe) {
            return;
        }

        Comision::create([
            'fecha' => $this->fecha,
            'logistica_id' => $this->id,
            'cant_personas' => $totalPersonas,
            'monto' => (float) $totalPrecio * 0.10,
            'estado_pago' => 'pendiente',
            'observaciones' => $this->titulo,
            'comisionable_id' => $comisionableId,
            'comisionable_type' => $comisionableType,
            'activo' => true,
        ]);
    }

    public function ventas()
    {
        return $this->belongsToMany(Venta::class, 'logistica_ventas', 'logistica_id', 'venta_id');
    }

    public function comisiones()
    {
        return $this->hasMany(Comision::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function guia()
    {
        return $this->belongsTo(Guia::class);
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function agencia()
    {
        return $this->belongsTo(Proveedor::class, 'agencia_id');
    }
}
