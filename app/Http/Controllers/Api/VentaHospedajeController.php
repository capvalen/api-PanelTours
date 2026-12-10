<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VentaHospedaje;
use App\Models\VentaItem;
use Illuminate\Http\Request;

class VentaHospedajeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return VentaHospedaje::orderBy('id', 'desc')->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $item = VentaHospedaje::create($request->all());
        return response()->json($item);
    }

    /**
     * Asocia un hospedaje al item de venta, creando el registro con valores
     * iniciales si todavía no existe.
     */
    public function asociar(Request $request)
    {
        $datos = $request->validate([
            'venta_item_id' => ['required', 'integer'],
            'hospedaje_id' => ['required', 'integer', 'exists:hospedajes,id'],
        ]);

        $ventaItem = VentaItem::findOrFail($datos['venta_item_id']);

        if ($ventaItem->tipo !== 'hospedaje') {
            return response()->json(['message' => 'El item de venta no es de tipo hospedaje'], 422);
        }

        $existente = VentaHospedaje::where('venta_item_id', $ventaItem->id)->first();

        if ($existente) {
            if ($existente->hospedaje_id !== (int) $datos['hospedaje_id']) {
                $existente->update(['hospedaje_id' => $datos['hospedaje_id']]);
            }
            return $existente->load('hospedaje');
        }

        $venta = $ventaItem->venta;

        $item = VentaHospedaje::create([
            'venta_item_id' => $ventaItem->id,
            'hospedaje_id' => $datos['hospedaje_id'],
            'tipo_habitacion' => 'Sin asignar',
            'fecha_ingreso' => $venta?->fecha,
            'fecha_salida' => null,
            'hora_checkin' => null,
            'hora_checkout' => null,
            'num_habitaciones' => 1,
            'cantidad_noches' => 0,
            'cantidad_adultos' => $venta?->cuantas_personas ?: 1,
            'cantidad_ninos' => 0,
            'precio_por_noche' => 0,
            'precio' => 0,
            'requiere_cuna' => false,
            'habitacion_fumador' => false,
            'preferencias_especiales' => '',
        ]);

        return response()->json($item->load('hospedaje'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return VentaHospedaje::find($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $item = VentaHospedaje::findOrFail($id);
        $item->update($request->all());
        return $item;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $item = VentaHospedaje::findOrFail($id);
        if (isset($item->activo)) {
            $item->update(['activo' => 0]);
        } else {
            $item->delete();
        }
        return response()->json(["message" => "VentaHospedaje eliminado"]);
    }
}
