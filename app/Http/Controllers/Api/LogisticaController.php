<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guia;
use App\Models\Logistica;
use App\Models\LogisticaVenta;
use App\Models\Proveedor;
use App\Models\Vehiculo;
use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LogisticaController extends Controller
{
    public function index(Request $request)
    {
        $query = Logistica::with([
                'ventas' => fn ($q) => $q->whereNotIn('estado', ['anulado', 'finalizado'])->with('cliente', 'personas'),
                'guia',
                'vehiculo',
            ])
            ->orderBy('fecha', 'desc');

        // Las operaciones cerradas (anuladas o finalizadas) se ven en Cierre operativo,
        // no en la lista diaria de logística. Con ?estados=... se puede pedir un subconjunto.
        if ($request->filled('estados')) {
            $estados = array_values(array_filter(array_map('trim', explode(',', $request->estados))));
            $query->whereIn('estado', $estados);
        } else {
            $query->whereNotIn('estado', ['anulado', 'finalizado']);
        }

        if ($request->filled('fecha')) {
            $query->whereDate('fecha', $request->fecha);
        } elseif ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->hasta);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        return $query->get();
    }

    public function show(int $id)
    {
        return Logistica::with([
                'ventas' => fn ($q) => $q->whereNotIn('estado', ['anulado', 'finalizado'])->with('cliente', 'personas'),
                'usuario',
                'guia',
                'vehiculo',
                'agencia',
                'comisiones',
            ])->findOrFail($id);
    }

    public function update(Request $request, int $id)
    {
        $item = Logistica::findOrFail($id);
        $oldEstado = $item->estado;
        $oldGuiaId = $item->guia_id ? (int) $item->guia_id : null;
        $oldVehiculoId = $item->vehiculo_id ? (int) $item->vehiculo_id : null;
        $oldAgenciaId = $item->agencia_id ? (int) $item->agencia_id : null;
        $item->update($request->all());

        $newGuiaId = $item->guia_id ? (int) $item->guia_id : null;
        $newVehiculoId = $item->vehiculo_id ? (int) $item->vehiculo_id : null;
        $newAgenciaId = $item->agencia_id ? (int) $item->agencia_id : null;

        // Comisiones de vendedores (10%) al finalizar la logística
        if ($oldEstado !== 'finalizado' && $item->estado === 'finalizado') {
            $item->generarComisiones($request->input('monto'));
        }

        // Comisión de guía: se crea con monto 0 al asignarlo y se desactiva al retirarlo
        if ($newGuiaId && $newGuiaId !== $oldGuiaId) {
            $item->asegurarComision($newGuiaId, Guia::class);
        } elseif (!$newGuiaId && $oldGuiaId) {
            $item->desactivarComision($oldGuiaId, Guia::class);
        }

        // Comisión de vehículo: se crea con monto 0 al asignarlo y se desactiva al retirarlo
        if ($newVehiculoId && $newVehiculoId !== $oldVehiculoId) {
            $item->asegurarComision($newVehiculoId, Vehiculo::class);
        } elseif (!$newVehiculoId && $oldVehiculoId) {
            $item->desactivarComision($oldVehiculoId, Vehiculo::class);
        }

        // Comisión de agencia (proveedor): misma lógica que guía y vehículo
        if ($newAgenciaId && $newAgenciaId !== $oldAgenciaId) {
            $item->asegurarComision($newAgenciaId, Proveedor::class);
        } elseif (!$newAgenciaId && $oldAgenciaId) {
            $item->desactivarComision($oldAgenciaId, Proveedor::class);
        }

        return response()->json($item->load('agencia', 'comisiones'));
    }

    public function actualizarComision(Request $request, int $id)
    {
        $request->validate([
            'tipo' => 'required|in:guia,vehiculo,agencia',
            'monto' => 'required|numeric|min:0',
        ]);

        $item = Logistica::findOrFail($id);

        if ($request->tipo === 'guia') {
            $comisionableType = Guia::class;
            $comisionableId = $item->guia_id;
        } elseif ($request->tipo === 'agencia') {
            $comisionableType = Proveedor::class;
            $comisionableId = $item->agencia_id;
        } else {
            $comisionableType = Vehiculo::class;
            $comisionableId = $item->vehiculo_id;
        }

        if (!$comisionableId) {
            return response()->json(['message' => 'No hay ' . $request->tipo . ' asignado en esta logística.'], 422);
        }

        $comision = $item->asegurarComision($comisionableId, $comisionableType);
        $comision->update(['monto' => $request->monto]);

        return response()->json($comision);
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $logistica = Logistica::create($data);

        if ($request->has('venta_id')) {
            LogisticaVenta::create([
                'logistica_id' => $logistica->id,
                'venta_id' => $request->venta_id,
            ]);
        }

        return response()->json($logistica, 201);
    }

    public function vincularVenta(Request $request)
    {
        $request->validate([
            'logistica_id' => 'required|exists:logistica,id',
            'venta_id' => 'required|exists:ventas,id',
        ]);

        LogisticaVenta::create([
            'logistica_id' => $request->logistica_id,
            'venta_id' => $request->venta_id,
        ]);

        return response()->json(['message' => 'Venta vinculada']);
    }

    public function generarManifiestoPdf(string $token)
    {
        $encoded = $token;
        if (!$encoded) {
            return response()->json(['error' => 'Parámetro inválido'], 400);
        }
        $decoded = base64_decode($encoded);
        $json = strrev($decoded);
        $data = json_decode($json, true);
        $id = $data['id'] ?? null;
        if (!$id) {
            return response()->json(['error' => 'ID no encontrado'], 400);
        }
        $logistica = Logistica::with('ventas.cliente', 'ventas.personas', 'guia', 'vehiculo', 'usuario')->findOrFail($id);

        $logoPath = public_path('images/logo.webp');
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $img = imagecreatefromwebp($logoPath);
            if ($img) {
                imagefilter($img, IMG_FILTER_GRAYSCALE);
                ob_start();
                imagewebp($img);
                $logoBase64 = base64_encode(ob_get_clean());
                imagedestroy($img);
            }
        }

        $data = [
            'logistica' => $logistica,
            'logoBase64' => $logoBase64,
        ];

        $pdf = Pdf::loadView('pdf.manifiesto', $data);
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('manifiesto-' . $logistica->id . '.pdf');
    }

    public function generarManifiestoPasajerosPdf(string $token)
    {
        $encoded = $token;
        if (!$encoded) {
            return response()->json(['error' => 'Parámetro inválido'], 400);
        }
        $decoded = base64_decode($encoded);
        $json = strrev($decoded);
        $data = json_decode($json, true);
        $id = $data['id'] ?? null;
        if (!$id) {
            return response()->json(['error' => 'ID no encontrado'], 400);
        }
        $logistica = Logistica::with('ventas.cliente', 'ventas.personas', 'guia', 'vehiculo', 'usuario')->findOrFail($id);

        $logoPath = public_path('images/logo.webp');
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $img = imagecreatefromwebp($logoPath);
            if ($img) {
                imagefilter($img, IMG_FILTER_GRAYSCALE);
                ob_start();
                imagewebp($img);
                $logoBase64 = base64_encode(ob_get_clean());
                imagedestroy($img);
            }
        }

        $data = [
            'logistica' => $logistica,
            'logoBase64' => $logoBase64,
        ];

        $pdf = Pdf::loadView('pdf.manifiesto-pasajeros', $data);
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('manifiesto-pasajeros-' . $logistica->id . '.pdf');
    }
}
