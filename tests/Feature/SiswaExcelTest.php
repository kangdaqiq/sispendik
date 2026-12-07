<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SiswaExcelTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    private function makeUploadedExcel(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIdx => $row) {
            foreach ($row as $colIdx => $value) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValueExplicit($colLetter . ($rowIdx + 1), (string) $value, DataType::TYPE_STRING);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'test_siswa_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile(
            $tempPath,
            'siswa-import.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_export_siswa_downloads_xlsx_and_respects_filters(): void
    {
        $admin = $this->createAdmin();

        Siswa::create([
            'nis' => '20260001',
            'nisn' => '0011223344',
            'nik' => '1812024207110004',
            'tahun_masuk' => 2026,
            'nama' => 'Zalfa Naila',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2011-07-02',
            'no_telp' => '085758446107',
            'status' => 'aktif',
        ]);

        Siswa::create([
            'nis' => '20260002',
            'nisn' => '0099887766',
            'nik' => '1812024207110009',
            'tahun_masuk' => 2025,
            'nama' => 'Budi Lulus',
            'jenis_kelamin' => 'L',
            'status' => 'lulus',
        ]);

        $response = $this->actingAs($admin)->get(route('siswa.export', ['status' => 'aktif', 'tahun_masuk' => 2026]));

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );

        $downloadedFile = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($downloadedFile);
        $rows = $spreadsheet->getActiveSheet()->toArray();

        // Header + 1 filtered row (aktif only)
        $this->assertCount(2, $rows);
        $this->assertSame('20260001', (string) $rows[1][0]);
        $this->assertSame('0011223344', (string) $rows[1][1]);
        $this->assertSame('1812024207110004', (string) $rows[1][2]);
        $this->assertSame('Zalfa Naila', (string) $rows[1][3]);
        $this->assertSame('2011-07-02', (string) $rows[1][7]);
    }

    public function test_download_template_siswa_returns_valid_xlsx(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('siswa.template'));

        $response->assertStatus(200);
        $downloadedFile = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($downloadedFile);

        $this->assertSame(2, $spreadsheet->getSheetCount());
        $this->assertSame('Data Siswa', $spreadsheet->getSheet(0)->getTitle());
        $this->assertSame('Petunjuk', $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame('NIS *', $spreadsheet->getSheet(0)->getCell('A1')->getValue());
    }

    public function test_import_siswa_creates_and_updates_records(): void
    {
        $admin = $this->createAdmin();

        Siswa::create([
            'nis' => '20260001',
            'nisn' => '0011223344',
            'nik' => '1812024207110004',
            'nama' => 'Nama Lama',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);

        $file = $this->makeUploadedExcel([
            ['NIS *', 'NISN', 'NIK', 'Nama Lengkap *', 'Jenis Kelamin (L/P) *', 'Tanggal Lahir (YYYY-MM-DD)', 'No Telp/WA', 'Status'],
            ['20260001', '0011223344', '1812024207110004', 'Nama Baru Diupdate', 'Perempuan', '2011-07-02', '081234567890', 'aktif'],
            ['20260002', '0055667788', '1812024207110005', 'Ahmad Baru', 'L', '15/05/2010', '082233445566', 'aktif'],
        ]);

        $response = $this->actingAs($admin)->post(route('siswa.import'), [
            'file' => $file,
            'mode' => 'upsert',
        ]);

        $response->assertRedirect(route('siswa.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('import_errors');

        $this->assertDatabaseHas('siswa', [
            'nis' => '20260001',
            'nama' => 'Nama Baru Diupdate',
            'nisn' => '0011223344',
            'nik' => '1812024207110004',
            'no_telp' => '081234567890',
        ]);

        $this->assertDatabaseHas('siswa', [
            'nis' => '20260002',
            'nama' => 'Ahmad Baru',
            'jenis_kelamin' => 'L',
            'nisn' => '0055667788',
            'nik' => '1812024207110005',
            'tanggal_lahir' => '2010-05-15 00:00:00',
        ]);
    }

    public function test_import_siswa_skip_mode_and_row_validation_errors(): void
    {
        $admin = $this->createAdmin();

        Siswa::create([
            'nis' => '20260001',
            'nisn' => '0011223344',
            'nik' => '1812024207110004',
            'nama' => 'Tetap Tidak Berubah',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
        ]);

        $file = $this->makeUploadedExcel([
            ['NIS', 'NISN', 'NIK', 'Nama Lengkap', 'Jenis Kelamin'],
            ['20260001', '0011223344', '1812024207110004', 'Harus Dilewati', 'P'],
            ['20260003', '0011223344', '1812024207110099', 'Duplikat NISN', 'L'],
            ['20260004', '0099999999', '1812024207110088', 'JK Salah', 'X'],
            ['20260005', '0088888888', '1812024207110077', 'Siswa Valid', 'L'],
        ]);

        $response = $this->actingAs($admin)->post(route('siswa.import'), [
            'file' => $file,
            'mode' => 'skip',
        ]);

        $response->assertRedirect(route('siswa.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('import_errors');

        // Existing NIS stayed unchanged
        $this->assertDatabaseHas('siswa', [
            'nis' => '20260001',
            'nama' => 'Tetap Tidak Berubah',
        ]);

        // Valid row imported despite other rows failing
        $this->assertDatabaseHas('siswa', [
            'nis' => '20260005',
            'nama' => 'Siswa Valid',
            'nisn' => '0088888888',
            'nik' => '1812024207110077',
        ]);

        // Invalid rows not imported
        $this->assertDatabaseMissing('siswa', ['nis' => '20260003']);
        $this->assertDatabaseMissing('siswa', ['nis' => '20260004']);
    }

    public function test_export_then_reimport_roundtrip_preserves_data(): void
    {
        $admin = $this->createAdmin();

        $siswa = Siswa::create([
            'nis' => '20269999',
            'nisn' => '0098765432',
            'nik' => '1812024207110099',
            'tahun_masuk' => 2024,
            'nama' => 'Roundtrip Siswa',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Palembang',
            'tanggal_lahir' => '2011-03-20',
            'no_telp' => '081299998888',
            'nama_ayah' => 'Ayah Roundtrip',
            'nama_ibu' => 'Ibu Roundtrip',
            'status' => 'aktif',
        ]);

        $exportResponse = $this->actingAs($admin)->get(route('siswa.export'));
        $exportResponse->assertStatus(200);

        $exportedPath = $exportResponse->baseResponse->getFile()->getPathname();
        $copyPath = tempnam(sys_get_temp_dir(), 'roundtrip_') . '.xlsx';
        copy($exportedPath, $copyPath);

        // Delete original and re-import from the exported file
        $siswa->delete();
        $this->assertDatabaseMissing('siswa', ['nis' => '20269999']);

        $uploaded = new UploadedFile(
            $copyPath,
            'roundtrip.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $importResponse = $this->actingAs($admin)->post(route('siswa.import'), [
            'file' => $uploaded,
            'mode' => 'upsert',
        ]);

        $importResponse->assertRedirect(route('siswa.index'));
        $importResponse->assertSessionHas('success');
        $importResponse->assertSessionMissing('import_errors');

        $this->assertDatabaseHas('siswa', [
            'nis' => '20269999',
            'nisn' => '0098765432',
            'nik' => '1812024207110099',
            'tahun_masuk' => 2024,
            'nama' => 'Roundtrip Siswa',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Palembang',
            'no_telp' => '081299998888',
            'nama_ayah' => 'Ayah Roundtrip',
            'nama_ibu' => 'Ibu Roundtrip',
            'status' => 'aktif',
        ]);
    }

    public function test_siswa_crud_and_index_filter_with_tahun_masuk(): void
    {
        $admin = $this->createAdmin();

        $storeResponse = $this->actingAs($admin)->post(route('siswa.store'), [
            'nis' => '20267777',
            'nisn' => '0077776666',
            'nik' => '1812024207117777',
            'tahun_masuk' => 2025,
            'nama' => 'Siswa Tahun Masuk',
            'jenis_kelamin' => 'L',
        ]);
        $storeResponse->assertRedirect(route('siswa.index'));

        $siswa = Siswa::where('nis', '20267777')->firstOrFail();
        $this->assertSame(2025, $siswa->tahun_masuk);

        Siswa::create([
            'nis' => '20268888',
            'nama' => 'Siswa Lain 2026',
            'jenis_kelamin' => 'P',
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ]);

        $indexResponse = $this->actingAs($admin)->get(route('siswa.index', ['tahun_masuk' => 2025]));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Siswa Tahun Masuk');
        $indexResponse->assertDontSee('Siswa Lain 2026');

        $showResponse = $this->actingAs($admin)->get(route('siswa.show', $siswa));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Tahun Masuk');
        $showResponse->assertSee('2025');
    }

    public function test_import_rejects_invalid_tahun_masuk(): void
    {
        $admin = $this->createAdmin();

        $file = $this->makeUploadedExcel([
            ['NIS', 'Nama Lengkap', 'Jenis Kelamin', 'Tahun Masuk'],
            ['20261111', 'Tahun Salah', 'L', 'abc'],
            ['20261112', 'Tahun Valid', 'P', '2024'],
        ]);

        $response = $this->actingAs($admin)->post(route('siswa.import'), [
            'file' => $file,
            'mode' => 'upsert',
        ]);

        $response->assertRedirect(route('siswa.index'));
        $response->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('siswa', ['nis' => '20261111']);
        $this->assertDatabaseHas('siswa', [
            'nis' => '20261112',
            'tahun_masuk' => 2024,
        ]);
    }

    public function test_siswa_index_uses_bootstrap_four_pagination(): void
    {
        $admin = $this->createAdmin();

        for ($i = 1; $i <= 16; $i++) {
            Siswa::create([
                'nis' => '2026' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'nama' => 'Siswa ' . $i,
                'jenis_kelamin' => 'L',
                'status' => 'aktif',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('siswa.index'));
        $response->assertStatus(200);
        $response->assertSee('class="pagination"', false);
        $response->assertDontSee('w-5 h-5', false);
    }
}
