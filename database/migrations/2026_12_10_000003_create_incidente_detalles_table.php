<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incidente_detalles')) {
            return;
        }

        Schema::create('incidente_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incidente_id')->constrained('incidentes')->cascadeOnDelete();
            $table->enum('gravedad', ['leve', 'moderado', 'grave', 'crítico', 'fatal']);
            $table->boolean('atencion_medica')->default(false);
            $table->boolean('involucro_autoridades')->default(false);
            $table->enum('que_autoridad', ['Policía', 'Bomberos', 'Defensa Civil', 'MINCETUR', 'Municipalidad'])->nullable();
            $table->string('acta')->nullable();
            $table->decimal('desembolso', 10, 2)->default(0);
            $table->text('motivo_desembolso')->nullable();
            $table->json('fotos')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidente_detalles');
    }
};
