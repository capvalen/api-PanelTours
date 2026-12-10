<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incidente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IncidenteController extends Controller
{
    public function index(int $logisticaId)
    {
        return Incidente::with('detalle', 'usuario')
            ->where('logistica_id', $logisticaId)
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->get();
    }

    public function show(int $id)
    {
        return Incidente::with('detalle', 'usuario', 'logistica')->findOrFail($id);
    }

    public function store(Request $request, int $logisticaId)
    {
        $datos = $request->validate([
            'tipo_evento' => 'required|in:accidente menor,accidente con lesión,incidente operativo,pérdida de pertenencias,problema médico',
            'fecha' => 'required|date',
            'hora' => 'required',
            'asunto' => 'required|string|max:255',
            'lugar' => 'nullable|string|max:255',
            'proveedor_involucrado' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
            'detalle' => 'required|array',
            'detalle.gravedad' => 'required|in:leve,moderado,grave,crítico,fatal',
            'detalle.atencion_medica' => 'boolean',
            'detalle.involucro_autoridades' => 'boolean',
            'detalle.que_autoridad' => 'nullable|in:Policía,Bomberos,Defensa Civil,MINCETUR,Municipalidad',
            'detalle.acta' => 'nullable|string|max:255',
            'detalle.desembolso' => 'nullable|numeric|min:0',
            'detalle.motivo_desembolso' => 'nullable|string',
            'detalle.fotos' => 'nullable|array',
            'detalle.fotos.*' => 'string',
        ]);

        $incidente = DB::transaction(function () use ($datos, $logisticaId, $request) {
            $incidente = Incidente::create([
                'logistica_id' => $logisticaId,
                'usuario_id' => $request->user()?->id,
                'tipo_evento' => $datos['tipo_evento'],
                'fecha' => $datos['fecha'],
                'hora' => $datos['hora'],
                'asunto' => $datos['asunto'],
                'lugar' => $datos['lugar'] ?? null,
                'proveedor_involucrado' => $datos['proveedor_involucrado'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            $detalle = $datos['detalle'];

            $incidente->detalle()->create([
                'gravedad' => $detalle['gravedad'],
                'atencion_medica' => (bool) ($detalle['atencion_medica'] ?? false),
                'involucro_autoridades' => (bool) ($detalle['involucro_autoridades'] ?? false),
                'que_autoridad' => $detalle['que_autoridad'] ?? null,
                'acta' => $detalle['acta'] ?? null,
                'desembolso' => $detalle['desembolso'] ?? 0,
                'motivo_desembolso' => $detalle['motivo_desembolso'] ?? null,
                'fotos' => $detalle['fotos'] ?? [],
            ]);

            return $incidente;
        });

        return response()->json($incidente->load('detalle', 'usuario'), 201);
    }

    public function subirFotos(Request $request)
    {
        $request->validate([
            'fotos' => 'required|array|min:1',
            'fotos.*' => 'image|max:10240',
        ]);

        $carpeta = public_path('images/incidentes');
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }

        $rutas = [];
        foreach ($request->file('fotos') as $archivo) {
            $nombre = Str::uuid() . '.' . $archivo->getClientOriginalExtension();
            $archivo->move($carpeta, $nombre);
            $rutas[] = 'images/incidentes/' . $nombre;
        }

        return response()->json(['fotos' => $rutas]);
    }
}
