<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidenteDetalle extends Model
{
    use HasFactory;

    protected $table = 'incidente_detalles';

    protected $fillable = [
        'incidente_id',
        'gravedad',
        'atencion_medica',
        'involucro_autoridades',
        'que_autoridad',
        'acta',
        'desembolso',
        'motivo_desembolso',
        'fotos',
    ];

    protected $casts = [
        'atencion_medica' => 'boolean',
        'involucro_autoridades' => 'boolean',
        'desembolso' => 'decimal:2',
        'fotos' => 'array',
    ];

    public function incidente()
    {
        return $this->belongsTo(Incidente::class);
    }
}
