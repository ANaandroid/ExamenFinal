<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marca la dosis que ya fue reemplazada por una posterior de la misma
     * vacuna, para que deje de aparecer como "por vencer" o "vencida".
     */
    public function up(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->timestamp('superseded_at')->nullable()->after('next_dose_at');
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropColumn('superseded_at');
        });
    }
};
