<?php

namespace Tests\Feature;

use App\Services\SiswaExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SiswaExcelServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeExcelFile(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIdx => $row) {
            foreach ($row as $colIdx => $value) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValueExplicit($colLetter . ($rowIdx + 1), (string) $value, DataType::TYPE_STRING);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'test_excel_svc_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        return $tempPath;
    }

    public function test_import_auto_formats_text_fields_to_title_case_by_default(): void
    {
        $path = $this->makeExcelFile([
            [
                'NIS', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir',
                'Agama', 'Sekolah Asal', 'Alamat Detail', 'Desa', 'Kabupaten',
                'Provinsi', 'Nama Ayah', 'Pendidikan Ayah', 'Pekerjaan Ayah', 'Status',
            ],
            [
                '20261001', '  AHMAD   fauzi  ', 'L', 'BANDAR LAMPUNG',
                'ISLAM', 'smpn 1 metro', 'jl. merdeka rt 01 rw 02', 'sukamaju', 'lampung tengah',
                'lampung', 'budi SANTOSO', 'sma/smk/sederajat', 'pns', 'AKTIF',
            ],
        ]);

        try {
            $result = (new SiswaExcelService())->importFromFile($path, 'upsert');
        } finally {
            @unlink($path);
        }

        $this->assertSame(1, $result['created']);
        $this->assertSame([], $result['errors']);

        $this->assertDatabaseHas('siswa', [
            'nis' => '20261001',
            'nama' => 'Ahmad Fauzi',
            'tempat_lahir' => 'Bandar Lampung',
            'agama' => 'Islam',
            'sekolah_asal' => 'SMPN 1 Metro',
            'alamat_detail' => 'Jl. Merdeka RT 01 RW 02',
            'desa' => 'Sukamaju',
            'kabupaten' => 'Lampung Tengah',
            'provinsi' => 'Lampung',
            'nama_ayah' => 'Budi Santoso',
            'pendidikan_ayah' => 'SMA/SMK/Sederajat',
            'pekerjaan_ayah' => 'PNS',
            'status' => 'aktif',
        ]);
    }

    public function test_import_preserves_original_casing_when_auto_format_disabled(): void
    {
        $path = $this->makeExcelFile([
            ['NIS', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir'],
            ['20261002', 'AHMAD FAUZI', 'L', 'BANDAR LAMPUNG'],
        ]);

        try {
            $result = (new SiswaExcelService())->importFromFile($path, 'upsert', false);
        } finally {
            @unlink($path);
        }

        $this->assertSame(1, $result['created']);
        $this->assertSame([], $result['errors']);

        $this->assertDatabaseHas('siswa', [
            'nis' => '20261002',
            'nama' => 'AHMAD FAUZI',
            'tempat_lahir' => 'BANDAR LAMPUNG',
        ]);
    }
}
