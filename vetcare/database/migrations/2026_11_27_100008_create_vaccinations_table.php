<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Carnet de vacunación y desparasitaciones.
     */
    public function up(): void
    {
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('veterinarian_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('vacuna'); // App\Enums\VaccinationType
            $table->string('name'); // ej. Séxtuple, Antirrábica
            $table->string('batch_number')->nullable(); // lote
            $table->date('applied_at');
            $table->date('next_dose_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();

            $table->index('next_dose_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccinations');
    }
};
