<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reclamo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReclamoController extends Controller
{
    private const ESTADOS = 'Recibido,En análisis,En negociación,Resuelto,Cerrado sin solución,Derivado legal';
    private const CANALES = 'Presencial,Web,Email,WhatsApp,Teléfono,Libro de Reclamaciones,Redes sociales';
    private const ORIGENES = 'Cliente directo,Tercero,Agencia intermediaria,Operador';
    private const CLASIFICACIONES = 'Servicio deficiente,Incumplimiento de itinerario,Trato del personal,Problema con transporte,Problema con hospedaje,Cobro indebido,Información engañosa,Otro';

    public function index(int $ventaId)
    {
        return Reclamo::with('bitacora.usuario', 'registradoPor')
            ->where('venta_id', $ventaId)
            ->orderByDesc('fecha_hora_recepcion')
            ->get();
    }

    public function show(int $id)
    {
        return Reclamo::with('bitacora.usuario', 'registradoPor', 'venta')->findOrFail($id);
    }

    public function store(Request $request, int $ventaId)
    {
        $datos = $request->validate([
            'fecha_hora_recepcion' => 'required|date',
            'canal_recepcion' => 'required|in:' . self::CANALES,
            'origen' => 'required|in:' . self::ORIGENES,
            'es_titular' => 'boolean',
            'nombre_completo' => 'nullable|string|max:255',
            'tipo_documento' => 'nullable|in:D.N.I.,C.E.,Pasaporte',
            'numero_documento' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string',
            'involucrados' => 'nullable|string',
            'clasificacion' => 'required|in:' . self::CLASIFICACIONES,
            'prioridad' => 'required|in:Baja,Media,Alta,Crítica',
            'monto_reclamado' => 'nullable|numeric|min:0',
            'descripcion_reclamo' => 'nullable|string',
            'detalle_reclamo' => 'nullable|string',
            'pedido_concreto' => 'nullable|string',
            'adjuntos' => 'nullable|array',
            'adjuntos.*' => 'string',
        ]);

        $recepcion = Carbon::parse($datos['fecha_hora_recepcion']);
        $esTitular = (bool) ($datos['es_titular'] ?? true);

        $reclamo = Reclamo::create([
            'venta_id' => $ventaId,
            'fecha_hora_recepcion' => $recepcion,
            'fecha_limite' => $this->sumarDiasHabiles($recepcion->copy()->startOfDay(), 15),
            'canal_recepcion' => $datos['canal_recepcion'],
            'origen' => $datos['origen'],
            'es_titular' => $esTitular,
            'nombre_completo' => $esTitular ? null : ($datos['nombre_completo'] ?? null),
            'tipo_documento' => $esTitular ? 'D.N.I.' : ($datos['tipo_documento'] ?? 'D.N.I.'),
            'numero_documento' => $esTitular ? null : ($datos['numero_documento'] ?? null),
            'email' => $esTitular ? null : ($datos['email'] ?? null),
            'telefono' => $esTitular ? null : ($datos['telefono'] ?? null),
            'direccion' => $esTitular ? null : ($datos['direccion'] ?? null),
            'involucrados' => $datos['involucrados'] ?? null,
            'clasificacion' => $datos['clasificacion'],
            'prioridad' => $datos['prioridad'],
            'monto_reclamado' => $datos['monto_reclamado'] ?? 0,
            'descripcion_reclamo' => $datos['descripcion_reclamo'] ?? null,
            'detalle_reclamo' => $datos['detalle_reclamo'] ?? null,
            'pedido_concreto' => $datos['pedido_concreto'] ?? null,
            'estado' => 'Recibido',
            'registrado_por' => $request->user()?->id,
            'adjuntos' => $datos['adjuntos'] ?? [],
        ]);

        return response()->json($reclamo->load('bitacora.usuario', 'registradoPor'), 201);
    }

    public function update(Request $request, int $id)
    {
        $datos = $request->validate([
            'estado' => 'required|in:' . self::ESTADOS,
            'funcionario_asignado' => 'nullable|string|max:255',
            'observaciones_internas' => 'nullable|string',
            'fecha_cierre' => 'nullable|date',
            'adjuntos' => 'nullable|array',
            'adjuntos.*' => 'string',
        ]);

        $reclamo = Reclamo::findOrFail($id);

        $fechaCierre = $datos['fecha_cierre'] ?? $reclamo->fecha_cierre;
        if (in_array($datos['estado'], ['Resuelto', 'Cerrado sin solución'], true) && !$fechaCierre) {
            $fechaCierre = now();
        }

        $reclamo->update([
            'estado' => $datos['estado'],
            'funcionario_asignado' => $datos['funcionario_asignado'] ?? null,
            'observaciones_internas' => $datos['observaciones_internas'] ?? null,
            'fecha_cierre' => $fechaCierre,
            'adjuntos' => $datos['adjuntos'] ?? $reclamo->adjuntos,
        ]);

        return response()->json($reclamo->load('bitacora.usuario', 'registradoPor'));
    }

    public function storeBitacora(Request $request, int $id)
    {
        $datos = $request->validate([
            'fecha_hora_accion' => 'required|date',
            'tipo_accion' => 'required|in:Llamada,Email,Reunión,Negociación,Compensación otorgada',
            'descripcion' => 'required|string',
            'proxima_accion' => 'nullable|string',
            'proxima_accion_fecha' => 'nullable|date',
            'adjuntos' => 'nullable|array',
            'adjuntos.*' => 'string',
        ]);

        $reclamo = Reclamo::findOrFail($id);

        $bitacora = $reclamo->bitacora()->create([
            'fecha_hora_accion' => $datos['fecha_hora_accion'],
            'usuario_responsable_id' => $request->user()?->id,
            'tipo_accion' => $datos['tipo_accion'],
            'descripcion' => $datos['descripcion'],
            'proxima_accion' => $datos['proxima_accion'] ?? null,
            'proxima_accion_fecha' => $datos['proxima_accion_fecha'] ?? null,
            'adjuntos' => $datos['adjuntos'] ?? [],
        ]);

        return response()->json($bitacora->load('usuario'), 201);
    }

    public function subirAdjuntos(Request $request)
    {
        $request->validate([
            'archivos' => 'required|array|min:1',
            'archivos.*' => 'file|max:5120',
        ], [
            'archivos.*.max' => 'El archivo no puede ser superior a 5MB',
        ]);

        $carpeta = public_path('adjuntos/reclamos');
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }

        $rutas = [];
        foreach ($request->file('archivos') as $archivo) {
            $nombre = Str::uuid() . '.' . $archivo->getClientOriginalExtension();
            $archivo->move($carpeta, $nombre);
            $rutas[] = 'adjuntos/reclamos/' . $nombre;
        }

        return response()->json(['archivos' => $rutas]);
    }

    private function sumarDiasHabiles(Carbon $fecha, int $dias): Carbon
    {
        $resultado = $fecha->copy();
        $agregados = 0;

        while ($agregados < $dias) {
            $resultado->addDay();
            if (!$resultado->isWeekend()) {
                $agregados++;
            }
        }

        return $resultado;
    }
}
