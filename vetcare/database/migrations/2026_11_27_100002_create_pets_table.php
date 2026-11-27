<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique(); // para el código QR público
            $table->string('name');
            $table->string('species', 30); // perro, gato, ave, conejo, reptil, otro
            $table->string('breed')->nullable();
            $table->enum('sex', ['macho', 'hembra']);
            $table->date('birth_date')->nullable();
            $table->decimal('weight', 6, 2)->nullable(); // kg
            $table->string('color')->nullable();
            $table->boolean('sterilized')->default(false);
            $table->text('allergies')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('deceased')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
