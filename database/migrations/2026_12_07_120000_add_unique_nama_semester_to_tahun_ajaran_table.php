<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $hasDuplicates = DB::table('tahun_ajaran')
            ->select('nama', 'semester')
            ->groupBy('nama', 'semester')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (!$hasDuplicates) {
            Schema::table('tahun_ajaran', function (Blueprint $table) {
                $table->unique(['nama', 'semester'], 'tahun_ajaran_nama_semester_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->dropUnique('tahun_ajaran_nama_semester_unique');
        });
    }
};
