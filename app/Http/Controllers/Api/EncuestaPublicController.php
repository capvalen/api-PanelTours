<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Encuesta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EncuestaPublicController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tour' => ['required', 'integer', 'min:1'],
            'respuestas' => ['required', 'array'],
        ]);

        $encuesta = Encuesta::create([
            'tour' => $validated['tour'],
            'respuestas' => $validated['respuestas'],
            'activo' => 1,
        ]);

        return response()->json([
            'message' => 'Encuesta guardada correctamente.',
            'id' => $encuesta->id,
        ], 201);
    }
}
