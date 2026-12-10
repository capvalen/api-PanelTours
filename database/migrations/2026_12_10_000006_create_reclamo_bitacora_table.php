<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reclamo_bitacora')) {
            return;
        }

        Schema::create('reclamo_bitacora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reclamo_id')->constrained('reclamos')->cascadeOnDelete();
            $table->dateTime('fecha_hora_accion');
            $table->foreignId('usuario_responsable_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->enum('tipo_accion', ['Llamada', 'Email', 'Reunión', 'Negociación', 'Compensación otorgada']);
            $table->text('descripcion');
            $table->text('proxima_accion')->nullable();
            $table->date('proxima_accion_fecha')->nullable();
            $table->json('adjuntos')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamo_bitacora');
    }
};
