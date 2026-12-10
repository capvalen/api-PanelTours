<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incidente extends Model
{
    use HasFactory;

    protected $table = 'incidentes';

    protected $fillable = [
        'logistica_id',
        'usuario_id',
        'tipo_evento',
        'fecha',
        'hora',
        'asunto',
        'lugar',
        'proveedor_involucrado',
        'observaciones',
    ];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
        'hora' => 'string',
    ];

    public function logistica()
    {
        return $this->belongsTo(Logistica::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function detalle()
    {
        return $this->hasOne(IncidenteDetalle::class);
    }
}
