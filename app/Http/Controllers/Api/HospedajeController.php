<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hospedaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class HospedajeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Hospedaje::query();

        if ($request->filled('departamento_id')) {
            $query->where('departamento_id', $request->departamento_id);
        }

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $buscar = $request->buscar;
                $q->where('ruc', 'like', '%'.$buscar.'%')
                    ->orWhere('hospedaje', 'like', '%'.$buscar.'%')
                    ->orWhere('contacto', 'like', '%'.$buscar.'%')
                    ->orWhere('celular', 'like', '%'.$buscar.'%');
            });
        }

        return $query->orderBy('id', 'desc')->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $item = Hospedaje::create($request->all());
        return response()->json($item);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return Hospedaje::find($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $item = Hospedaje::findOrFail($id);
        $item->update($request->all());
        return $item;
    }

    /**
     * Consulta un RUC en el servicio externo de SUNAT.
     */
    public function buscarSunat(string $ruc)
    {
        $ruc = preg_replace('/\D/', '', $ruc);

        if (strlen($ruc) !== 11) {
            return response()->json(['error' => 'El RUC debe tener 11 dígitos'], 422);
        }

        try {
            $url = rtrim(config('services.sunat.url'), '/');
            $token = config('services.sunat.token');

            $resp = Http::timeout(10)->get("{$url}/{$ruc}/{$token}");

            if (! $resp->successful()) {
                return response()->json(['error' => 'RUC no encontrado'], 404);
            }

            $data = $resp->json();

            if (empty($data) || ! empty($data['error']) || empty($data['ruc'])) {
                return response()->json(['error' => 'RUC no encontrado'], 404);
            }

            return response()->json([
                'ruc'          => $data['ruc'],
                'razon_social' => $data['razon'] ?? '',
                'direccion'    => $data['direccion'] ?? '',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'RUC no encontrado'], 404);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $item = Hospedaje::findOrFail($id);
        if (isset($item->activo)) {
            $item->update(['activo' => 0]);
        } else {
            $item->delete();
        }
        return response()->json(["message" => "Hospedaje eliminado"]);
    }
}
