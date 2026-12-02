<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Encuesta extends Model
{
    use HasFactory;

    protected $table = 'encuestas';

    protected $fillable = [
        'tour',
        'respuestas',
        'activo',
    ];

    protected $casts = [
        'tour' => 'integer',
        'respuestas' => 'array',
        'activo' => 'boolean',
    ];
}
