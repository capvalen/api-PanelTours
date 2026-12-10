<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reclamo extends Model
{
    use HasFactory;

    protected $table = 'reclamos';

    protected $fillable = [
        'venta_id',
        'fecha_hora_recepcion',
        'fecha_limite',
        'canal_recepcion',
        'origen',
        'es_titular',
        'nombre_completo',
        'tipo_documento',
        'numero_documento',
        'email',
        'telefono',
        'direccion',
        'involucrados',
        'clasificacion',
        'prioridad',
        'monto_reclamado',
        'descripcion_reclamo',
        'detalle_reclamo',
        'pedido_concreto',
        'estado',
        'funcionario_asignado',
        'registrado_por',
        'observaciones_internas',
        'fecha_cierre',
        'adjuntos',
    ];

    protected $casts = [
        'fecha_hora_recepcion' => 'datetime',
        'fecha_limite' => 'date:Y-m-d',
        'fecha_cierre' => 'datetime',
        'es_titular' => 'boolean',
        'monto_reclamado' => 'decimal:2',
        'adjuntos' => 'array',
    ];

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function registradoPor()
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    public function bitacora()
    {
        return $this->hasMany(ReclamoBitacora::class)->orderByDesc('fecha_hora_accion');
    }
}
