<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reclamos')) {
            return;
        }

        Schema::create('reclamos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas')->cascadeOnDelete();

            $table->dateTime('fecha_hora_recepcion');
            $table->date('fecha_limite');
            $table->enum('canal_recepcion', ['Presencial', 'Web', 'Email', 'WhatsApp', 'Teléfono', 'Libro de Reclamaciones', 'Redes sociales']);
            $table->enum('origen', ['Cliente directo', 'Tercero', 'Agencia intermediaria', 'Operador']);

            // Datos del reclamante
            $table->boolean('es_titular')->default(true);
            $table->string('nombre_completo')->nullable();
            $table->enum('tipo_documento', ['D.N.I.', 'C.E.', 'Pasaporte'])->default('D.N.I.');
            $table->string('numero_documento', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->text('direccion')->nullable();
            $table->text('involucrados')->nullable();

            // Reclamo
            $table->enum('clasificacion', ['Servicio deficiente', 'Incumplimiento de itinerario', 'Trato del personal', 'Problema con transporte', 'Problema con hospedaje', 'Cobro indebido', 'Información engañosa', 'Otro']);
            $table->enum('prioridad', ['Baja', 'Media', 'Alta', 'Crítica'])->default('Media');
            $table->decimal('monto_reclamado', 10, 2)->default(0);
            $table->text('descripcion_reclamo')->nullable();
            $table->text('detalle_reclamo')->nullable();
            $table->text('pedido_concreto')->nullable();

            // Gestión y estado
            $table->enum('estado', ['Recibido', 'En análisis', 'En negociación', 'Resuelto', 'Cerrado sin solución', 'Derivado legal'])->default('Recibido');
            $table->string('funcionario_asignado')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->text('observaciones_internas')->nullable();
            $table->dateTime('fecha_cierre')->nullable();
            $table->json('adjuntos')->nullable();

            $table->timestamps();

            $table->index('venta_id');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamos');
    }
};
