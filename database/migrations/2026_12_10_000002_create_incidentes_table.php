<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incidentes')) {
            return;
        }

        Schema::create('incidentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistica_id')->constrained('logistica')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->enum('tipo_evento', [
                'accidente menor',
                'accidente con lesión',
                'incidente operativo',
                'pérdida de pertenencias',
                'problema médico',
            ]);
            $table->date('fecha');
            $table->time('hora');
            $table->string('asunto');
            $table->string('lugar')->nullable();
            $table->string('proveedor_involucrado')->nullable();
            $table->text('observaciones')->nullable();
            $table->boolean('es_incidente')->default(true)->comment('Indica si el registro es un incidente (true) o un accidente (false)');
            $table->timestamps();

            $table->index('logistica_id');
            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidentes');
    }
};
