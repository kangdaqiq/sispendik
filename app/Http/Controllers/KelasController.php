<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Jurusan;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelasController extends Controller
{
    public function index()
    {
        $kelas = Kelas::with(['tahunAjaran', 'jurusan', 'waliKelas'])->latest()->paginate(15);
        return view('kelas.index', compact('kelas'));
    }

    public function create()
    {
        $jurusan = Jurusan::all();
        $guru = Guru::where('status', 'aktif')->get();
        $ta = TahunAjaran::all();
        return view('kelas.create', compact('jurusan', 'guru', 'ta'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'jurusan_id' => 'nullable|exists:jurusan,id',
            'wali_kelas_id' => 'nullable|exists:guru,id',
            'tingkat' => 'required|in:X,XI,XII',
            'nama' => 'required|string',
            'kapasitas' => 'nullable|integer|min:1',
        ]);
        Kelas::create($validated);
        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function show(Kelas $kela)
    {
        $kela->load([
            'tahunAjaran',
            'jurusan',
            'waliKelas',
            'siswa' => fn ($q) => $q->orderBy('kelas_siswa.nomor_absen')->orderBy('nama'),
            'jadwal.mataPelajaran',
            'jadwal.guru',
        ]);

        $availableSiswa = Siswa::where('status', 'aktif')
            ->whereDoesntHave('kelas', function ($q) use ($kela) {
                $q->where('kelas_siswa.tahun_ajaran_id', $kela->tahun_ajaran_id);
            })
            ->orderBy('nama')
            ->get();

        $tahunMasukList = $availableSiswa->pluck('tahun_masuk')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return view('kelas.show', [
            'kelas' => $kela,
            'availableSiswa' => $availableSiswa,
            'tahunMasukList' => $tahunMasukList,
        ]);
    }

    public function addSiswa(Request $request, Kelas $kela)
    {
        $validated = $request->validate([
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'integer|exists:siswa,id',
        ], [
            'siswa_ids.required' => 'Pilih minimal satu siswa.',
            'siswa_ids.min' => 'Pilih minimal satu siswa.',
        ]);

        $selectedIds = array_values(array_unique($validated['siswa_ids']));

        // Only attach active students who are not yet in any class for this tahun ajaran
        $eligibleStudents = Siswa::whereIn('id', $selectedIds)
            ->where('status', 'aktif')
            ->whereDoesntHave('kelas', function ($q) use ($kela) {
                $q->where('kelas_siswa.tahun_ajaran_id', $kela->tahun_ajaran_id);
            })
            ->orderBy('nama')
            ->get();

        if ($eligibleStudents->isEmpty()) {
            return redirect()->route('kelas.show', $kela)
                ->with('error', 'Siswa yang dipilih sudah terdaftar di kelas pada tahun ajaran ini atau tidak aktif.');
        }

        $currentCount = $kela->siswa()
            ->wherePivot('tahun_ajaran_id', $kela->tahun_ajaran_id)
            ->count();

        if ($kela->kapasitas && ($currentCount + $eligibleStudents->count()) > $kela->kapasitas) {
            $sisa = max(0, $kela->kapasitas - $currentCount);
            return redirect()->route('kelas.show', $kela)
                ->with('error', "Jumlah siswa melebihi kapasitas kelas ({$kela->kapasitas}). Sisa kuota tersedia: {$sisa} siswa.");
        }

        $nextAbsen = (int) DB::table('kelas_siswa')
            ->where('kelas_id', $kela->id)
            ->where('tahun_ajaran_id', $kela->tahun_ajaran_id)
            ->max('nomor_absen') + 1;

        $attachData = [];
        foreach ($eligibleStudents as $siswa) {
            $attachData[$siswa->id] = [
                'tahun_ajaran_id' => $kela->tahun_ajaran_id,
                'nomor_absen' => $nextAbsen++,
            ];
        }

        $kela->siswa()->attach($attachData);

        return redirect()->route('kelas.show', $kela)
            ->with('success', $eligibleStudents->count() . " siswa berhasil ditambahkan ke kelas {$kela->nama}.");
    }

    public function removeSiswa(Kelas $kela, Siswa $siswa)
    {
        $kela->siswa()
            ->wherePivot('tahun_ajaran_id', $kela->tahun_ajaran_id)
            ->detach($siswa->id);

        return redirect()->route('kelas.show', $kela)
            ->with('success', "{$siswa->nama} berhasil dikeluarkan dari kelas {$kela->nama}.");
    }

    public function edit(Kelas $kela)
    {
        $jurusan = Jurusan::all();
        $guru = Guru::where('status', 'aktif')->get();
        $ta = TahunAjaran::all();
        return view('kelas.edit', ['kelas' => $kela, 'jurusan' => $jurusan, 'guru' => $guru, 'ta' => $ta]);
    }

    public function update(Request $request, Kelas $kela)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'jurusan_id' => 'nullable|exists:jurusan,id',
            'wali_kelas_id' => 'nullable|exists:guru,id',
            'tingkat' => 'required|in:X,XI,XII',
            'nama' => 'required|string',
            'kapasitas' => 'nullable|integer|min:1',
        ]);
        $kela->update($validated);
        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil diupdate.');
    }

    public function destroy(Kelas $kela)
    {
        $kela->delete();
        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil dihapus.');
    }
}
