<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('siswa', 'nik')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('nik')->unique()->nullable()->after('nisn');
            });
        }

        if (!Schema::hasColumn('siswa', 'nama_ayah')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('nama_ayah')->nullable()->after('status_ayah');
            });
        }

        // Perbaiki data siswa lama yang kolom nisn-nya terisi NIK dari pendaftarans
        $siswaList = DB::table('siswa')
            ->whereNotNull('nisn')
            ->where('nisn', '!=', '')
            ->get(['id', 'nisn', 'nik']);

        foreach ($siswaList as $siswa) {
            $pendaftaran = DB::table('pendaftarans')
                ->where('nik', $siswa->nisn)
                ->first(['nik', 'nisn']);

            if ($pendaftaran) {
                $realNisn = ($pendaftaran->nisn !== null && trim($pendaftaran->nisn) !== '')
                    ? trim($pendaftaran->nisn)
                    : null;

                if ($realNisn !== null) {
                    $nisnExists = DB::table('siswa')
                        ->where('nisn', $realNisn)
                        ->where('id', '!=', $siswa->id)
                        ->exists();
                    if ($nisnExists) {
                        $realNisn = null;
                    }
                }

                $nikValue = $pendaftaran->nik;
                $nikExists = DB::table('siswa')
                    ->where('nik', $nikValue)
                    ->where('id', '!=', $siswa->id)
                    ->exists();

                DB::table('siswa')
                    ->where('id', $siswa->id)
                    ->update([
                        'nisn' => $realNisn,
                        'nik' => $nikExists ? $siswa->nik : $nikValue,
                    ]);
            }
        }

        // Lengkapi kolom nik bagi siswa yang nisn-nya sudah sesuai dengan pendaftarans.nisn
        $siswaWithoutNik = DB::table('siswa')
            ->whereNull('nik')
            ->whereNotNull('nisn')
            ->where('nisn', '!=', '')
            ->get(['id', 'nisn']);

        foreach ($siswaWithoutNik as $siswa) {
            $pendaftaran = DB::table('pendaftarans')
                ->where('nisn', $siswa->nisn)
                ->first(['nik']);

            if ($pendaftaran && !empty($pendaftaran->nik)) {
                $nikExists = DB::table('siswa')
                    ->where('nik', $pendaftaran->nik)
                    ->where('id', '!=', $siswa->id)
                    ->exists();

                if (!$nikExists) {
                    DB::table('siswa')
                        ->where('id', $siswa->id)
                        ->update(['nik' => $pendaftaran->nik]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('siswa', 'nik')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->dropUnique(['nik']);
                $table->dropColumn('nik');
            });
        }
    }
};
