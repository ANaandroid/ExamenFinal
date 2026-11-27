<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Formato SOAP: agrega la anamnesis (lo que cuenta el dueño) al Subjetivo
     * y el examen físico al Objetivo. Las columnas existentes no cambian.
     */
    public function up(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $table->text('anamnesis')->nullable()->after('symptoms');
            $table->text('physical_exam')->nullable()->after('heart_rate');
        });
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropColumn(['anamnesis', 'physical_exam']);
        });
    }
};
