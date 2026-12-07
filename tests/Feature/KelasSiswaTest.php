<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelasSiswaTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    private function createKelas(int $kapasitas = 35): Kelas
    {
        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-15',
            'tanggal_selesai' => '2026-12-20',
            'is_aktif' => true,
        ]);

        $jurusan = Jurusan::create([
            'kode' => 'IPA',
            'nama' => 'IPA',
        ]);

        return Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jurusan_id' => $jurusan->id,
            'tingkat' => 'X',
            'nama' => 'X-IPA-1',
            'kapasitas' => $kapasitas,
        ]);
    }

    public function test_kelas_show_lists_only_unassigned_active_students_in_modal(): void
    {
        $admin = $this->createAdmin();
        $kelas = $this->createKelas();
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'jurusan_id' => $kelas->jurusan_id,
            'tingkat' => 'X',
            'nama' => 'X-IPA-2',
            'kapasitas' => 35,
        ]);

        $tersedia = Siswa::create([
            'nis' => '20260001',
            'nama' => 'Budi Tersedia',
            'jenis_kelamin' => 'L',
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ]);

        $sudahDiKelasLain = Siswa::create([
            'nis' => '20260002',
            'nama' => 'Ani Sudah Punya Kelas',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);
        $kelasLain->siswa()->attach($sudahDiKelasLain->id, [
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nomor_absen' => 1,
        ]);

        $nonaktif = Siswa::create([
            'nis' => '20260003',
            'nama' => 'Cici Lulus',
            'jenis_kelamin' => 'P',
            'status' => 'lulus',
        ]);

        $response = $this->actingAs($admin)->get(route('kelas.show', $kelas));
        $response->assertStatus(200);
        $response->assertSee($tersedia->nama);
        $response->assertDontSee($sudahDiKelasLain->nama);
        $response->assertDontSee($nonaktif->nama);
    }

    public function test_add_multiple_students_to_kelas_assigns_sequential_nomor_absen(): void
    {
        $admin = $this->createAdmin();
        $kelas = $this->createKelas();

        $siswaB = Siswa::create([
            'nis' => '20260001',
            'nama' => 'Zaki Pratama',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        $siswaA = Siswa::create([
            'nis' => '20260002',
            'nama' => 'Alya Putri',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)->post(route('kelas.siswa.store', $kelas), [
            'siswa_ids' => [$siswaB->id, $siswaA->id],
        ]);

        $response->assertRedirect(route('kelas.show', $kelas));
        $response->assertSessionHas('success');

        // Alphabetical order: Alya = 1, Zaki = 2
        $this->assertDatabaseHas('kelas_siswa', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswaA->id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nomor_absen' => 1,
        ]);
        $this->assertDatabaseHas('kelas_siswa', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswaB->id,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nomor_absen' => 2,
        ]);
    }

    public function test_add_siswa_respects_kapasitas_limit(): void
    {
        $admin = $this->createAdmin();
        $kelas = $this->createKelas(1);

        $s1 = Siswa::create(['nis' => '20260011', 'nama' => 'Siswa 1', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $s2 = Siswa::create(['nis' => '20260012', 'nama' => 'Siswa 2', 'jenis_kelamin' => 'P', 'status' => 'aktif']);

        $response = $this->actingAs($admin)->post(route('kelas.siswa.store', $kelas), [
            'siswa_ids' => [$s1->id, $s2->id],
        ]);

        $response->assertRedirect(route('kelas.show', $kelas));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('kelas_siswa', 0);
    }

    public function test_remove_siswa_from_kelas_detaches_record(): void
    {
        $admin = $this->createAdmin();
        $kelas = $this->createKelas();

        $siswa = Siswa::create(['nis' => '20260021', 'nama' => 'Siswa Hapus', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $kelas->siswa()->attach($siswa->id, [
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nomor_absen' => 1,
        ]);

        $response = $this->actingAs($admin)->delete(route('kelas.siswa.destroy', [$kelas, $siswa]));

        $response->assertRedirect(route('kelas.show', $kelas));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('kelas_siswa', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
        ]);
    }
}
