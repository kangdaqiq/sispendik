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
    public function index(Request $request)
    {
        $aktifTa = TahunAjaran::aktif();
        $tahunAjarans = TahunAjaran::orderByDesc('is_aktif')
            ->orderByDesc('tanggal_mulai')
            ->get();

        $filter = $request->input('tahun_ajaran_id', $aktifTa ? 'aktif_year' : 'all');

        $query = Kelas::with(['tahunAjaran', 'jurusan', 'waliKelas'])
            ->withCount('siswa');

        if ($filter === 'aktif_year') {
            $rombelIds = TahunAjaran::rombelIdsFor();
            if (!empty($rombelIds)) {
                $query->whereIn('tahun_ajaran_id', $rombelIds);
            }
        } elseif ($filter !== 'all' && is_numeric($filter)) {
            $rombelIds = TahunAjaran::rombelIdsFor((int) $filter);
            if (!empty($rombelIds)) {
                $query->whereIn('tahun_ajaran_id', $rombelIds);
            }
        }

        $kelas = $query->orderBy('tingkat')->orderBy('nama')->paginate(15)->withQueryString();

        return view('kelas.index', compact('kelas', 'tahunAjarans', 'filter', 'aktifTa'));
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

        $rombelTaIds = TahunAjaran::rombelIdsFor($kela->tahun_ajaran_id);

        $availableSiswa = Siswa::where('status', 'aktif')
            ->whereDoesntHave('kelas', function ($q) use ($rombelTaIds) {
                $q->whereIn('kelas_siswa.tahun_ajaran_id', $rombelTaIds);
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
        $outcome = $this->attachStudentsToKelas($kela, $selectedIds);

        if (!$outcome['ok']) {
            return redirect()->route('kelas.show', $kela)->with('error', $outcome['message']);
        }

        return redirect()->route('kelas.show', $kela)
            ->with('success', $outcome['count'] . " siswa berhasil ditambahkan ke kelas {$kela->nama}.");
    }

    public function kenaikanForm(Request $request)
    {
        $aktifTa = TahunAjaran::aktif();
        $asalKelasId = $request->input('asal_kelas_id');

        $kelasAsalList = Kelas::with(['tahunAjaran', 'jurusan'])
            ->withCount('siswa')
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $selectedAsalKelas = null;
        $asalSiswaList = collect();

        if ($asalKelasId) {
            $selectedAsalKelas = Kelas::with(['tahunAjaran', 'jurusan'])->find($asalKelasId);
            if ($selectedAsalKelas) {
                $asalSiswaList = $selectedAsalKelas->siswa()
                    ->where('siswa.status', 'aktif')
                    ->orderBy('kelas_siswa.nomor_absen')
                    ->orderBy('siswa.nama')
                    ->get();
            }
        }

        $targetTaIds = TahunAjaran::rombelIdsFor();
        $kelasTujuanQuery = Kelas::with(['tahunAjaran', 'jurusan'])
            ->withCount('siswa')
            ->orderBy('tingkat')
            ->orderBy('nama');

        if (!empty($targetTaIds)) {
            $kelasTujuanQuery->whereIn('tahun_ajaran_id', $targetTaIds);
        }
        if ($selectedAsalKelas) {
            $kelasTujuanQuery->where('id', '!=', $selectedAsalKelas->id);
        }

        $kelasTujuanList = $kelasTujuanQuery->get();

        return view('kelas.kenaikan', compact(
            'aktifTa',
            'kelasAsalList',
            'selectedAsalKelas',
            'asalSiswaList',
            'kelasTujuanList'
        ));
    }

    public function kenaikanProcess(Request $request)
    {
        $validated = $request->validate([
            'asal_kelas_id' => 'required|integer|exists:kelas,id',
            'aksi' => 'required|in:naik_kelas,lulus',
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'integer|exists:siswa,id',
            'tujuan_kelas_id' => 'required_if:aksi,naik_kelas|nullable|integer|exists:kelas,id|different:asal_kelas_id',
        ], [
            'siswa_ids.required' => 'Pilih minimal satu siswa.',
            'siswa_ids.min' => 'Pilih minimal satu siswa.',
            'tujuan_kelas_id.required_if' => 'Pilih kelas tujuan untuk proses naik kelas.',
            'tujuan_kelas_id.different' => 'Kelas tujuan tidak boleh sama dengan kelas asal.',
        ]);

        $selectedIds = array_values(array_unique($validated['siswa_ids']));

        if ($validated['aksi'] === 'lulus') {
            $updated = Siswa::whereIn('id', $selectedIds)
                ->where('status', 'aktif')
                ->update(['status' => 'lulus']);

            return redirect()->route('kelas.kenaikan', ['asal_kelas_id' => $validated['asal_kelas_id']])
                ->with('success', "{$updated} siswa berhasil diluluskan (status diubah menjadi Lulus).");
        }

        $tujuanKelas = Kelas::findOrFail($validated['tujuan_kelas_id']);
        $outcome = $this->attachStudentsToKelas($tujuanKelas, $selectedIds);

        if (!$outcome['ok']) {
            return redirect()->route('kelas.kenaikan', ['asal_kelas_id' => $validated['asal_kelas_id']])
                ->with('error', $outcome['message']);
        }

        return redirect()->route('kelas.show', $tujuanKelas)
            ->with('success', $outcome['count'] . " siswa berhasil dinaikkan ke kelas {$tujuanKelas->nama}.");
    }

    /**
     * Attach eligible active students (not yet enrolled in the class's academic year)
     * with capacity check and sequential alphabetical nomor_absen.
     *
     * @return array{ok: bool, count: int, message?: string}
     */
    private function attachStudentsToKelas(Kelas $kelas, array $selectedIds): array
    {
        $rombelTaIds = TahunAjaran::rombelIdsFor($kelas->tahun_ajaran_id);

        $eligibleStudents = Siswa::whereIn('id', $selectedIds)
            ->where('status', 'aktif')
            ->whereDoesntHave('kelas', function ($q) use ($rombelTaIds) {
                $q->whereIn('kelas_siswa.tahun_ajaran_id', $rombelTaIds);
            })
            ->orderBy('nama')
            ->get();

        if ($eligibleStudents->isEmpty()) {
            return [
                'ok' => false,
                'count' => 0,
                'message' => 'Siswa yang dipilih sudah terdaftar di kelas pada tahun pelajaran ini atau tidak aktif.',
            ];
        }

        $currentCount = $kelas->siswa()
            ->wherePivot('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->count();

        if ($kelas->kapasitas && ($currentCount + $eligibleStudents->count()) > $kelas->kapasitas) {
            $sisa = max(0, $kelas->kapasitas - $currentCount);
            return [
                'ok' => false,
                'count' => 0,
                'message' => "Jumlah siswa melebihi kapasitas kelas ({$kelas->kapasitas}). Sisa kuota tersedia: {$sisa} siswa.",
            ];
        }

        $nextAbsen = (int) DB::table('kelas_siswa')
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->max('nomor_absen') + 1;

        $attachData = [];
        foreach ($eligibleStudents as $siswa) {
            $attachData[$siswa->id] = [
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'nomor_absen' => $nextAbsen++,
            ];
        }

        $kelas->siswa()->attach($attachData);

        return ['ok' => true, 'count' => $eligibleStudents->count()];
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
