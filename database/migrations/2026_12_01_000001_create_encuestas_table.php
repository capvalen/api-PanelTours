<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Respuestas de la encuesta de viaje y seguridad (página encuesta-seguridad.html).
     * `tour` corresponde al identificador enviado en el parámetro ?tour= de la URL.
     */
    public function up(): void
    {
        Schema::create('encuestas', function (Blueprint $table) {
            $table->id();
            $table->integer('tour');
            $table->json('respuestas');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index('tour');
            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encuestas');
    }
};
