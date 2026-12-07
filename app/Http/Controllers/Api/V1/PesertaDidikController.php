<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PesertaDidikResource;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PesertaDidikController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:aktif,nonaktif,lulus,pindah',
            'tahun_masuk' => 'nullable|integer|min:1900|max:2100',
            'kelas_id' => 'nullable|integer|exists:kelas,id',
            'jurusan_id' => 'nullable|integer|exists:jurusan,id',
            'tingkat' => 'nullable|in:X,XI,XII',
            'tahun_ajaran_id' => 'nullable|integer|exists:tahun_ajaran,id',
            'updated_since' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:500',
        ]);

        $targetTahunAjaranId = $validated['tahun_ajaran_id']
            ?? TahunAjaran::aktif()?->id;
        $targetTahunAjaranIds = TahunAjaran::rombelIdsFor($targetTahunAjaranId ? (int) $targetTahunAjaranId : null);
        $request->attributes->set('api_tahun_ajaran_id', $targetTahunAjaranId);
        $request->attributes->set('api_tahun_ajaran_ids', $targetTahunAjaranIds);

        $query = Siswa::query()->with([
            'kelas.tahunAjaran',
            'kelas.jurusan',
            'kelas.waliKelas',
        ]);

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['tahun_masuk'])) {
            $query->where('tahun_masuk', $validated['tahun_masuk']);
        }

        if (!empty($validated['updated_since'])) {
            $query->where('updated_at', '>=', $validated['updated_since']);
        }

        if (!empty($validated['kelas_id'])) {
            $kelasId = $validated['kelas_id'];
            $query->whereHas('kelas', function ($q) use ($kelasId, $targetTahunAjaranIds) {
                $q->where('kelas.id', $kelasId);
                if (!empty($targetTahunAjaranIds)) {
                    $q->whereIn('kelas_siswa.tahun_ajaran_id', $targetTahunAjaranIds);
                }
            });
        }

        if (!empty($validated['jurusan_id']) || !empty($validated['tingkat'])) {
            $jurusanId = $validated['jurusan_id'] ?? null;
            $tingkat = $validated['tingkat'] ?? null;
            $query->whereHas('kelas', function ($q) use ($jurusanId, $tingkat, $targetTahunAjaranIds) {
                if (!empty($targetTahunAjaranIds)) {
                    $q->whereIn('kelas_siswa.tahun_ajaran_id', $targetTahunAjaranIds);
                }
                if ($jurusanId) {
                    $q->where('kelas.jurusan_id', $jurusanId);
                }
                if ($tingkat) {
                    $q->where('kelas.tingkat', $tingkat);
                }
            });
        }

        $perPage = (int) ($validated['per_page'] ?? 50);
        $paginator = $query->orderBy('nama')->paginate($perPage)->withQueryString();

        return response()->json([
            'status' => 'success',
            'data' => PesertaDidikResource::collection($paginator->items())->resolve($request),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'tahun_ajaran_id' => $targetTahunAjaranId,
            ],
        ]);
    }

    public function show(Request $request, string $identifier): JsonResponse
    {
        $request->validate([
            'tahun_ajaran_id' => 'nullable|integer|exists:tahun_ajaran,id',
        ]);

        $targetTahunAjaranId = $request->input('tahun_ajaran_id')
            ? (int) $request->input('tahun_ajaran_id')
            : TahunAjaran::aktif()?->id;
        $targetTahunAjaranIds = TahunAjaran::rombelIdsFor($targetTahunAjaranId);
        $request->attributes->set('api_tahun_ajaran_id', $targetTahunAjaranId);
        $request->attributes->set('api_tahun_ajaran_ids', $targetTahunAjaranIds);

        $baseQuery = Siswa::query()->with([
            'kelas.tahunAjaran',
            'kelas.jurusan',
            'kelas.waliKelas',
        ]);

        $siswa = (clone $baseQuery)
            ->where(function ($q) use ($identifier) {
                $q->where('nis', $identifier)
                    ->orWhere('nisn', $identifier)
                    ->orWhere('nik', $identifier);
            })
            ->first();

        if (!$siswa && ctype_digit($identifier)) {
            $siswa = (clone $baseQuery)->where('id', (int) $identifier)->first();
        }

        if (!$siswa) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data peserta didik tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => (new PesertaDidikResource($siswa))->resolve($request),
        ]);
    }

    public function kelas(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => 'nullable|integer|exists:tahun_ajaran,id',
            'jurusan_id' => 'nullable|integer|exists:jurusan,id',
            'tingkat' => 'nullable|in:X,XI,XII',
            'aktif_only' => 'nullable|boolean',
        ]);

        $query = Kelas::query()
            ->with(['tahunAjaran', 'jurusan', 'waliKelas'])
            ->withCount('siswa');

        if (!empty($validated['tahun_ajaran_id'])) {
            $taIds = TahunAjaran::rombelIdsFor((int) $validated['tahun_ajaran_id']);
            if (!empty($taIds)) {
                $query->whereIn('tahun_ajaran_id', $taIds);
            }
        } elseif ($request->boolean('aktif_only')) {
            $taIds = TahunAjaran::rombelIdsFor();
            if (!empty($taIds)) {
                $query->whereIn('tahun_ajaran_id', $taIds);
            }
        }

        if (!empty($validated['jurusan_id'])) {
            $query->where('jurusan_id', $validated['jurusan_id']);
        }

        if (!empty($validated['tingkat'])) {
            $query->where('tingkat', $validated['tingkat']);
        }

        $kelasList = $query->orderBy('tingkat')->orderBy('nama')->get();

        return response()->json([
            'status' => 'success',
            'data' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat,
                'kapasitas' => $k->kapasitas,
                'jumlah_siswa' => $k->siswa_count,
                'tahun_ajaran' => $k->tahunAjaran ? [
                    'id' => $k->tahunAjaran->id,
                    'nama' => $k->tahunAjaran->nama,
                    'semester' => $k->tahunAjaran->semester,
                    'is_aktif' => $k->tahunAjaran->is_aktif,
                ] : null,
                'jurusan' => $k->jurusan ? [
                    'id' => $k->jurusan->id,
                    'kode' => $k->jurusan->kode,
                    'nama' => $k->jurusan->nama,
                ] : null,
                'wali_kelas' => $k->waliKelas ? [
                    'id' => $k->waliKelas->id,
                    'nip' => $k->waliKelas->nip,
                    'nama' => $k->waliKelas->nama,
                ] : null,
            ]),
        ]);
    }

    public function tahunAjaran(): JsonResponse
    {
        $list = TahunAjaran::orderByDesc('is_aktif')
            ->orderByDesc('tanggal_mulai')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $list->map(fn (TahunAjaran $ta) => [
                'id' => $ta->id,
                'nama' => $ta->nama,
                'semester' => $ta->semester,
                'tanggal_mulai' => $ta->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $ta->tanggal_selesai?->format('Y-m-d'),
                'is_aktif' => $ta->is_aktif,
            ]),
        ]);
    }
}
