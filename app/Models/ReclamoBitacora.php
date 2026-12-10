<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReclamoBitacora extends Model
{
    use HasFactory;

    protected $table = 'reclamo_bitacora';

    protected $fillable = [
        'reclamo_id',
        'fecha_hora_accion',
        'usuario_responsable_id',
        'tipo_accion',
        'descripcion',
        'proxima_accion',
        'proxima_accion_fecha',
        'adjuntos',
    ];

    protected $casts = [
        'fecha_hora_accion' => 'datetime',
        'proxima_accion_fecha' => 'date:Y-m-d',
        'adjuntos' => 'array',
    ];

    public function reclamo()
    {
        return $this->belongsTo(Reclamo::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_responsable_id');
    }
}
