<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';
    protected $fillable = ['nama', 'semester', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif'];
    protected $casts = ['is_aktif' => 'boolean', 'tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];

    public function kelas()
    {
        return $this->hasMany(Kelas::class);
    }
    public function kelasSiswa()
    {
        return $this->hasMany(KelasSiswa::class);
    }

    public static function aktif()
    {
        return static::where('is_aktif', true)->first();
    }

    /**
     * Return all tahun_ajaran IDs belonging to the same academic year (nama),
     * ordered with the primary/target ID first.
     * Allows classes created in Ganjil to remain active automatically in Genap.
     *
     * @return array<int, int>
     */
    public static function rombelIdsFor(?int $tahunAjaranId = null): array
    {
        $ta = $tahunAjaranId ? static::find($tahunAjaranId) : static::aktif();
        if (!$ta) {
            return [];
        }

        $ids = static::where('nama', $ta->nama)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Ensure target/active ID comes first
        usort($ids, fn ($a, $b) => ($a === (int) $ta->id ? -1 : ($b === (int) $ta->id ? 1 : $a <=> $b)));

        return $ids;
    }
}
