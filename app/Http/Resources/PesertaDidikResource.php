<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PesertaDidikResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $targetTahunAjaranIds = $request->attributes->get('api_tahun_ajaran_ids');
        if (!is_array($targetTahunAjaranIds)) {
            $singleId = $request->attributes->get('api_tahun_ajaran_id');
            $targetTahunAjaranIds = $singleId ? [(int) $singleId] : [];
        }

        $kelasCollection = $this->relationLoaded('kelas') ? $this->kelas : collect();
        $kelasAktif = null;
        if (!empty($targetTahunAjaranIds)) {
            foreach ($targetTahunAjaranIds as $taId) {
                $kelasAktif = $kelasCollection->first(
                    fn ($k) => (int) ($k->pivot->tahun_ajaran_id ?? $k->tahun_ajaran_id) === (int) $taId
                );
                if ($kelasAktif) {
                    break;
                }
            }
        } else {
            $kelasAktif = $kelasCollection->first();
        }

        $data = [
            'id' => $this->id,
            'nis' => $this->nis,
            'nisn' => $this->nisn,
            'nik' => $this->nik,
            'tahun_masuk' => $this->tahun_masuk,
            'nama' => $this->nama,
            'nama_panggilan' => $this->nama_panggilan,
            'jenis_kelamin' => $this->jenis_kelamin,
            'tempat_lahir' => $this->tempat_lahir,
            'tanggal_lahir' => $this->tanggal_lahir?->format('Y-m-d'),
            'agama' => $this->agama,
            'no_telp' => $this->no_telp,
            'sekolah_asal' => $this->sekolah_asal,
            'status' => $this->status,
            'anak_ke' => $this->anak_ke,
            'dari_bersaudara' => $this->dari_bersaudara,
            'status_anak' => $this->status_anak,
            'berat_badan' => $this->berat_badan,
            'tinggi_badan' => $this->tinggi_badan,
            'foto_url' => $this->foto ? Storage::disk('public')->url($this->foto) : null,
            'kelas_aktif' => $kelasAktif ? [
                'id' => $kelasAktif->id,
                'nama' => $kelasAktif->nama,
                'tingkat' => $kelasAktif->tingkat,
                'nomor_absen' => $kelasAktif->pivot->nomor_absen ?? null,
                'jurusan' => $kelasAktif->jurusan ? [
                    'id' => $kelasAktif->jurusan->id,
                    'kode' => $kelasAktif->jurusan->kode,
                    'nama' => $kelasAktif->jurusan->nama,
                ] : null,
                'wali_kelas' => $kelasAktif->waliKelas ? [
                    'id' => $kelasAktif->waliKelas->id,
                    'nip' => $kelasAktif->waliKelas->nip,
                    'nama' => $kelasAktif->waliKelas->nama,
                ] : null,
                'tahun_ajaran' => $kelasAktif->tahunAjaran ? [
                    'id' => $kelasAktif->tahunAjaran->id,
                    'nama' => $kelasAktif->tahunAjaran->nama,
                    'semester' => $kelasAktif->tahunAjaran->semester,
                ] : null,
            ] : null,
            'alamat' => [
                'singkat' => $this->alamat,
                'detail' => $this->alamat_detail,
                'rt' => $this->rt,
                'rw' => $this->rw,
                'desa' => $this->desa,
                'kecamatan' => $this->kecamatan,
                'kabupaten' => $this->kabupaten,
                'provinsi' => $this->provinsi,
                'kode_pos' => $this->kode_pos,
            ],
            'orang_tua' => [
                'ayah' => [
                    'status' => $this->status_ayah,
                    'nama' => $this->nama_ayah,
                    'pendidikan' => $this->pendidikan_ayah,
                    'pekerjaan' => $this->pekerjaan_ayah,
                    'no_telp' => $this->no_telp_ayah,
                ],
                'ibu' => [
                    'status' => $this->status_ibu,
                    'nama' => $this->nama_ibu,
                    'pendidikan' => $this->pendidikan_ibu,
                    'pekerjaan' => $this->pekerjaan_ibu,
                    'no_telp' => $this->no_telp_ibu,
                ],
                'wali' => [
                    'nama' => $this->nama_wali,
                    'pendidikan' => $this->pendidikan_wali,
                    'pekerjaan' => $this->pekerjaan_wali,
                    'no_telp' => $this->no_telp_wali,
                ],
                'alamat' => [
                    'sama_dengan_siswa' => (bool) $this->alamat_ortu_sama,
                    'detail' => $this->alamat_detail_ortu,
                    'rt' => $this->rt_ortu,
                    'rw' => $this->rw_ortu,
                    'desa' => $this->desa_ortu,
                    'kecamatan' => $this->kecamatan_ortu,
                    'kabupaten' => $this->kabupaten_ortu,
                    'provinsi' => $this->provinsi_ortu,
                    'kode_pos' => $this->kode_pos_ortu,
                ],
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if ($request->boolean('include_riwayat_kelas')) {
            $data['riwayat_kelas'] = $kelasCollection->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat,
                'nomor_absen' => $k->pivot->nomor_absen ?? null,
                'tahun_ajaran' => $k->tahunAjaran ? [
                    'id' => $k->tahunAjaran->id,
                    'nama' => $k->tahunAjaran->nama,
                    'semester' => $k->tahunAjaran->semester,
                ] : null,
            ])->values();
        }

        return $data;
    }
}
