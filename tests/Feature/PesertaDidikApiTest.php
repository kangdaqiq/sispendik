<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesertaDidikApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedAcademicData(): array
    {
        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-15',
            'tanggal_selesai' => '2026-12-20',
            'is_aktif' => true,
        ]);

        $jurusan = Jurusan::create([
            'kode' => 'TKJ',
            'nama' => 'Teknik Komputer dan Jaringan',
        ]);

        $wali = Guru::create([
            'nip' => '198501012010011001',
            'nama' => 'Pak Budi, S.Pd',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $kelas1 = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $jurusan->id,
            'wali_kelas_id' => $wali->id,
            'tingkat' => 'X',
            'nama' => 'X-TKJ-1',
            'kapasitas' => 35,
        ]);

        $kelas2 = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $jurusan->id,
            'tingkat' => 'XI',
            'nama' => 'XI-TKJ-1',
            'kapasitas' => 35,
        ]);

        $siswa1 = Siswa::create([
            'nis' => '20260001',
            'nisn' => '0101122334',
            'nik' => '1812024207110001',
            'tahun_masuk' => 2026,
            'nama' => 'Alya Naila',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Palembang',
            'tanggal_lahir' => '2011-07-02',
            'agama' => 'Islam',
            'no_telp' => '081234567890',
            'nama_ayah' => 'Eko',
            'nama_ibu' => 'Siti',
            'status' => 'aktif',
        ]);
        $kelas1->siswa()->attach($siswa1->id, [
            'tahun_ajaran_id' => $ta->id,
            'nomor_absen' => 1,
        ]);

        $siswa2 = Siswa::create([
            'nis' => '20250002',
            'nisn' => '0099887766',
            'nik' => '1812024207110002',
            'tahun_masuk' => 2025,
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'status' => 'lulus',
        ]);
        $kelas2->siswa()->attach($siswa2->id, [
            'tahun_ajaran_id' => $ta->id,
            'nomor_absen' => 2,
        ]);

        return compact('ta', 'jurusan', 'wali', 'kelas1', 'kelas2', 'siswa1', 'siswa2');
    }

    public function test_api_rejects_missing_or_invalid_key(): void
    {
        $this->getJson('/api/v1/peserta-didik')
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');

        $this->withHeader('X-API-Key', 'wrong-key')
            ->getJson('/api/v1/peserta-didik')
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');
    }

    public function test_api_authenticates_with_configured_env_key_and_filters_students(): void
    {
        $data = $this->seedAcademicData();
        config(['services.external_api.keys' => 'secret-app-key-1,secret-app-key-2']);

        $response = $this->withHeader('X-API-Key', 'secret-app-key-2')
            ->getJson('/api/v1/peserta-didik?status=aktif&tahun_masuk=2026&kelas_id=' . $data['kelas1']->id);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nis', '20260001')
            ->assertJsonPath('data.0.nisn', '0101122334')
            ->assertJsonPath('data.0.nik', '1812024207110001')
            ->assertJsonPath('data.0.tahun_masuk', 2026)
            ->assertJsonPath('data.0.kelas_aktif.nama', 'X-TKJ-1')
            ->assertJsonPath('data.0.kelas_aktif.nomor_absen', 1)
            ->assertJsonPath('data.0.kelas_aktif.wali_kelas.nama', 'Pak Budi, S.Pd')
            ->assertJsonPath('data.0.orang_tua.ayah.nama', 'Eko');
    }

    public function test_api_authenticates_with_bearer_database_token_and_blocks_inactive_or_expired(): void
    {
        $this->seedAcademicData();

        [$validModel, $plainValid] = ApiToken::issue('Aplikasi CBT');
        [, $plainExpired] = ApiToken::issue('Expired App', now()->subDay());
        [$inactiveModel, $plainInactive] = ApiToken::issue('Inactive App');
        $inactiveModel->update(['is_active' => false]);

        $this->withToken($plainValid)
            ->getJson('/api/v1/peserta-didik')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->assertNotNull($validModel->fresh()->last_used_at);

        $this->withToken($plainExpired)
            ->getJson('/api/v1/peserta-didik')
            ->assertStatus(401);

        $this->withToken($plainInactive)
            ->getJson('/api/v1/peserta-didik')
            ->assertStatus(401);
    }

    public function test_api_show_finds_student_by_id_nis_nisn_or_nik(): void
    {
        $data = $this->seedAcademicData();
        [, $token] = ApiToken::issue('Aplikasi Perpus');
        $siswa = $data['siswa1'];

        foreach ([(string) $siswa->id, $siswa->nis, $siswa->nisn, $siswa->nik] as $identifier) {
            $this->withToken($token)
                ->getJson('/api/v1/peserta-didik/' . $identifier . '?include_riwayat_kelas=1')
                ->assertStatus(200)
                ->assertJsonPath('data.id', $siswa->id)
                ->assertJsonPath('data.nis', '20260001')
                ->assertJsonCount(1, 'data.riwayat_kelas');
        }

        $this->withToken($token)
            ->getJson('/api/v1/peserta-didik/TIDAK_ADA_999')
            ->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    public function test_api_kelas_and_tahun_ajaran_endpoints(): void
    {
        $this->seedAcademicData();
        [, $token] = ApiToken::issue('E-Rapor');

        $this->withToken($token)
            ->getJson('/api/v1/kelas?aktif_only=1&tingkat=X')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'X-TKJ-1')
            ->assertJsonPath('data.0.jumlah_siswa', 1);

        $this->withToken($token)
            ->getJson('/api/v1/tahun-ajaran')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', '2026/2027')
            ->assertJsonPath('data.0.is_aktif', true);
    }

    public function test_artisan_command_creates_api_token(): void
    {
        $this->artisan('api:token', ['name' => 'Portal Orang Tua', '--days' => 30])
            ->expectsOutputToContain("API Token berhasil dibuat untuk 'Portal Orang Tua'")
            ->assertExitCode(0);

        $this->assertDatabaseHas('api_tokens', [
            'name' => 'Portal Orang Tua',
            'is_active' => true,
        ]);
    }

    public function test_api_inherits_classes_when_genap_semester_is_active(): void
    {
        $data = $this->seedAcademicData();
        [, $token] = ApiToken::issue('Aplikasi Absensi');

        // Deactivate 2026/2027 Ganjil and activate 2026/2027 Genap
        $data['ta']->update(['is_aktif' => false]);
        $taGenap = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'genap',
            'tanggal_mulai' => '2027-01-05',
            'tanggal_selesai' => '2027-06-20',
            'is_aktif' => true,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/peserta-didik/' . $data['siswa1']->nis)
            ->assertStatus(200)
            ->assertJsonPath('data.kelas_aktif.nama', 'X-TKJ-1')
            ->assertJsonPath('data.kelas_aktif.nomor_absen', 1);

        $this->withToken($token)
            ->getJson('/api/v1/kelas?aktif_only=1')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)
            ->getJson('/api/v1/tahun-ajaran')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $taGenap->id)
            ->assertJsonPath('data.0.semester', 'genap');
    }
}
