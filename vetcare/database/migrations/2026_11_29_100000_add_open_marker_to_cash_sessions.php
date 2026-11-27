<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Garantiza en la base de datos que solo haya una caja abierta: open_marker vale 1
     * mientras la caja está abierta y NULL al cerrarla. Un índice único permite muchos
     * NULL pero un solo 1, así que dos aperturas simultáneas no pueden coexistir.
     */
    public function up(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->unsignedTinyInteger('open_marker')->nullable()->unique()->after('closed_at');
        });

        // Cajas que ya estuvieran abiertas: solo la más reciente conserva la marca.
        $latestOpenId = DB::table('cash_sessions')->whereNull('closed_at')->max('id');

        if ($latestOpenId !== null) {
            DB::table('cash_sessions')->where('id', $latestOpenId)->update(['open_marker' => 1]);
        }
    }

    public function down(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->dropUnique(['open_marker']);
            $table->dropColumn('open_marker');
        });
    }
};
