<?php

namespace App\Services;

use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiswaExcelService
{
    /**
     * Column definitions: [field => [label, is_string]]
     */
    public const COLUMNS = [
        'nis' => ['label' => 'NIS *', 'string' => true],
        'nisn' => ['label' => 'NISN', 'string' => true],
        'nik' => ['label' => 'NIK', 'string' => true],
        'nama' => ['label' => 'Nama Lengkap *', 'string' => false],
        'nama_panggilan' => ['label' => 'Nama Panggilan', 'string' => false],
        'jenis_kelamin' => ['label' => 'Jenis Kelamin (L/P) *', 'string' => false],
        'tempat_lahir' => ['label' => 'Tempat Lahir', 'string' => false],
        'tanggal_lahir' => ['label' => 'Tanggal Lahir (YYYY-MM-DD)', 'string' => true],
        'agama' => ['label' => 'Agama', 'string' => false],
        'no_telp' => ['label' => 'No Telp/WA', 'string' => true],
        'sekolah_asal' => ['label' => 'Sekolah Asal', 'string' => false],
        'anak_ke' => ['label' => 'Anak Ke', 'string' => false],
        'dari_bersaudara' => ['label' => 'Dari Bersaudara', 'string' => false],
        'status_anak' => ['label' => 'Status Anak', 'string' => false],
        'berat_badan' => ['label' => 'Berat Badan (kg)', 'string' => false],
        'tinggi_badan' => ['label' => 'Tinggi Badan (cm)', 'string' => false],
        'alamat' => ['label' => 'Alamat Singkat', 'string' => false],
        'alamat_detail' => ['label' => 'Alamat Detail', 'string' => false],
        'rt' => ['label' => 'RT', 'string' => true],
        'rw' => ['label' => 'RW', 'string' => true],
        'desa' => ['label' => 'Desa/Kelurahan', 'string' => false],
        'kecamatan' => ['label' => 'Kecamatan', 'string' => false],
        'kabupaten' => ['label' => 'Kabupaten/Kota', 'string' => false],
        'provinsi' => ['label' => 'Provinsi', 'string' => false],
        'kode_pos' => ['label' => 'Kode Pos', 'string' => true],
        'status_ayah' => ['label' => 'Status Ayah', 'string' => false],
        'nama_ayah' => ['label' => 'Nama Ayah', 'string' => false],
        'pendidikan_ayah' => ['label' => 'Pendidikan Ayah', 'string' => false],
        'pekerjaan_ayah' => ['label' => 'Pekerjaan Ayah', 'string' => false],
        'no_telp_ayah' => ['label' => 'No Telp Ayah', 'string' => true],
        'status_ibu' => ['label' => 'Status Ibu', 'string' => false],
        'nama_ibu' => ['label' => 'Nama Ibu', 'string' => false],
        'pendidikan_ibu' => ['label' => 'Pendidikan Ibu', 'string' => false],
        'pekerjaan_ibu' => ['label' => 'Pekerjaan Ibu', 'string' => false],
        'no_telp_ibu' => ['label' => 'No Telp Ibu', 'string' => true],
        'nama_wali' => ['label' => 'Nama Wali', 'string' => false],
        'pendidikan_wali' => ['label' => 'Pendidikan Wali', 'string' => false],
        'pekerjaan_wali' => ['label' => 'Pekerjaan Wali', 'string' => false],
        'no_telp_wali' => ['label' => 'No Telp Wali', 'string' => true],
        'tahun_masuk' => ['label' => 'Tahun Masuk', 'string' => false],
        'status' => ['label' => 'Status', 'string' => false],
    ];

    /**
     * Header aliases (normalized lowercase alphanumeric) -> Siswa field name.
     */
    private const HEADER_ALIASES = [
        'nis' => 'nis',
        'nomorinduksiswa' => 'nis',
        'nisn' => 'nisn',
        'nik' => 'nik',
        'niksiswa' => 'nik',
        'nama' => 'nama',
        'namalengkap' => 'nama',
        'namasiswa' => 'nama',
        'namapanggilan' => 'nama_panggilan',
        'panggilan' => 'nama_panggilan',
        'jk' => 'jenis_kelamin',
        'jeniskelamin' => 'jenis_kelamin',
        'jeniskelaminlp' => 'jenis_kelamin',
        'tempatlahir' => 'tempat_lahir',
        'tanggallahir' => 'tanggal_lahir',
        'tanggallahiryyyymmdd' => 'tanggal_lahir',
        'tgllahir' => 'tanggal_lahir',
        'agama' => 'agama',
        'notelp' => 'no_telp',
        'notelpwa' => 'no_telp',
        'nohp' => 'no_telp',
        'nohpwa' => 'no_telp',
        'telepon' => 'no_telp',
        'sekolahasal' => 'sekolah_asal',
        'asalsekolah' => 'sekolah_asal',
        'anakke' => 'anak_ke',
        'daribersaudara' => 'dari_bersaudara',
        'jumlahsaudara' => 'dari_bersaudara',
        'statusanak' => 'status_anak',
        'beratbadan' => 'berat_badan',
        'beratbadankg' => 'berat_badan',
        'tinggibadan' => 'tinggi_badan',
        'tinggibadancm' => 'tinggi_badan',
        'alamat' => 'alamat',
        'alamatsingkat' => 'alamat',
        'alamatdetail' => 'alamat_detail',
        'rt' => 'rt',
        'rw' => 'rw',
        'desa' => 'desa',
        'desakelurahan' => 'desa',
        'kelurahan' => 'desa',
        'kecamatan' => 'kecamatan',
        'kabupaten' => 'kabupaten',
        'kabupatenkota' => 'kabupaten',
        'kota' => 'kabupaten',
        'provinsi' => 'provinsi',
        'kodepos' => 'kode_pos',
        'statusayah' => 'status_ayah',
        'namaayah' => 'nama_ayah',
        'pendidikanayah' => 'pendidikan_ayah',
        'pekerjaanayah' => 'pekerjaan_ayah',
        'notelpayah' => 'no_telp_ayah',
        'nohpayah' => 'no_telp_ayah',
        'statusibu' => 'status_ibu',
        'namaibu' => 'nama_ibu',
        'pendidikanibu' => 'pendidikan_ibu',
        'pekerjaanibu' => 'pekerjaan_ibu',
        'notelpibu' => 'no_telp_ibu',
        'nohpibu' => 'no_telp_ibu',
        'namawali' => 'nama_wali',
        'pendidikanwali' => 'pendidikan_wali',
        'pekerjaanwali' => 'pekerjaan_wali',
        'notelpwali' => 'no_telp_wali',
        'nohpwali' => 'no_telp_wali',
        'tahunmasuk' => 'tahun_masuk',
        'thnmasuk' => 'tahun_masuk',
        'angkatan' => 'tahun_masuk',
        'status' => 'status',
        'statussiswa' => 'status',
    ];

    /**
     * Build a Spreadsheet containing the given students.
     */
    public function buildExportSpreadsheet(Collection $siswaList): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        $exportColumns = self::COLUMNS;
        $exportColumns['kelas_aktif'] = ['label' => 'Kelas Aktif', 'string' => false];

        $headers = array_values(array_map(fn ($c) => $c['label'], $exportColumns));
        $fields = array_keys($exportColumns);

        $this->writeHeaderRow($sheet, $headers);

        $rowNum = 2;
        foreach ($siswaList as $siswa) {
            foreach ($fields as $colIdx => $field) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $cellCoord = $colLetter . $rowNum;

                if ($field === 'kelas_aktif') {
                    $value = $siswa->kelasAktif()?->nama ?? '';
                } elseif ($field === 'tanggal_lahir') {
                    $value = $siswa->tanggal_lahir ? $siswa->tanggal_lahir->format('Y-m-d') : '';
                } else {
                    $value = $siswa->{$field} ?? '';
                }

                if ($exportColumns[$field]['string']) {
                    $sheet->setCellValueExplicit($cellCoord, (string) $value, DataType::TYPE_STRING);
                    $sheet->getStyle($cellCoord)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                } else {
                    $sheet->setCellValue($cellCoord, $value);
                }
            }
            $rowNum++;
        }

        $this->finalizeSheetStyling($sheet, count($fields), max(2, $rowNum - 1));

        return $spreadsheet;
    }

    /**
     * Build a template Spreadsheet for importing students.
     */
    public function buildTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        $headers = array_values(array_map(fn ($c) => $c['label'], self::COLUMNS));
        $fields = array_keys(self::COLUMNS);

        $this->writeHeaderRow($sheet, $headers);

        $sample = [
            'nis' => '20260001',
            'nisn' => '0101234567',
            'nik' => '1812020101100001',
            'nama' => 'Contoh Nama Siswa',
            'nama_panggilan' => 'Contoh',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Bandar Lampung',
            'tanggal_lahir' => '2010-05-15',
            'agama' => 'Islam',
            'no_telp' => '081234567890',
            'sekolah_asal' => 'SMP Negeri 1',
            'anak_ke' => 1,
            'dari_bersaudara' => 2,
            'status_anak' => 'kandung',
            'berat_badan' => 45,
            'tinggi_badan' => 155,
            'alamat' => 'Jl. Merdeka No. 10',
            'alamat_detail' => 'Jl. Merdeka No. 10',
            'rt' => '01',
            'rw' => '02',
            'desa' => 'Sukamaju',
            'kecamatan' => 'Tanjung Karang',
            'kabupaten' => 'Bandar Lampung',
            'provinsi' => 'LAMPUNG',
            'kode_pos' => '35111',
            'status_ayah' => 'masih_hidup',
            'nama_ayah' => 'Budi Santoso',
            'pendidikan_ayah' => 'SMA/SMK/Sederajat',
            'pekerjaan_ayah' => 'Wiraswasta',
            'no_telp_ayah' => '081234567891',
            'status_ibu' => 'masih_hidup',
            'nama_ibu' => 'Siti Aminah',
            'pendidikan_ibu' => 'SMA/SMK/Sederajat',
            'pekerjaan_ibu' => 'Ibu Rumah Tangga',
            'no_telp_ibu' => '081234567892',
            'nama_wali' => '',
            'pendidikan_wali' => '',
            'pekerjaan_wali' => '',
            'no_telp_wali' => '',
            'tahun_masuk' => (int) date('Y'),
            'status' => 'aktif',
        ];

        foreach ($fields as $colIdx => $field) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $cellCoord = $colLetter . '2';
            $value = $sample[$field] ?? '';

            if (self::COLUMNS[$field]['string']) {
                $sheet->setCellValueExplicit($cellCoord, (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle($cellCoord)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            } else {
                $sheet->setCellValue($cellCoord, $value);
            }
        }

        // Format text columns down to row 200 so user-typed NIK/NISN/HP stay text
        foreach ($fields as $colIdx => $field) {
            if (self::COLUMNS[$field]['string']) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->getStyle("{$colLetter}2:{$colLetter}200")
                    ->getNumberFormat()
                    ->setFormatCode(NumberFormat::FORMAT_TEXT);
            }
        }

        $this->finalizeSheetStyling($sheet, count($fields), 2);

        // Add instructions sheet
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $instructions = [
            ['PETUNJUK IMPORT DATA SISWA'],
            [''],
            ['Kolom Wajib (*):', 'NIS, Nama Lengkap, dan Jenis Kelamin (L atau P).'],
            ['Format NISN / NIK / No HP:', 'Gunakan format Teks agar angka nol di depan tidak hilang dan tidak berubah menjadi notasi ilmiah (E+).'],
            ['Format Tanggal Lahir:', 'YYYY-MM-DD (contoh: 2010-05-15) atau DD/MM/YYYY.'],
            ['Jenis Kelamin:', 'L (Laki-laki) atau P (Perempuan).'],
            ['Status Anak:', 'kandung, tiri, atau angkat.'],
            ['Status Ayah / Ibu:', 'masih_hidup atau sudah_meninggal.'],
            ['Status Siswa:', 'aktif, nonaktif, lulus, atau pindah (default: aktif jika dikosongkan).'],
            ['Tahun Masuk:', 'Tahun 4 digit, contoh: ' . date('Y') . '.'],
            ['Catatan:', 'Hapus baris contoh pada sheet "Data Siswa" sebelum mengunggah file import.'],
        ];

        foreach ($instructions as $idx => $row) {
            $r = $idx + 1;
            $guide->setCellValue("A{$r}", $row[0] ?? '');
            if (isset($row[1])) {
                $guide->setCellValue("B{$r}", $row[1]);
            }
        }

        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $guide->getStyle('A3:A' . count($instructions))->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(28);
        $guide->getColumnDimension('B')->setWidth(85);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Save spreadsheet to a temporary file path and return the path.
     */
    public function saveToTempFile(Spreadsheet $spreadsheet): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'siswa_excel_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Import students from an uploaded Excel/CSV file.
     *
     * @param  string  $filePath
     * @param  string  $mode  'upsert' (create or update by NIS) or 'skip' (only create new)
     * @param  bool  $autoFormat  Automatically format text fields to Title Case (kapital huruf awal)
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFromFile(string $filePath, string $mode = 'upsert', bool $autoFormat = true): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, false, false);

        $result = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        if (count($rows) < 2) {
            $result['errors'][] = 'File Excel tidak berisi data siswa (minimal 1 baris header dan 1 baris data).';
            return $result;
        }

        // Map header row -> field names
        $headerRow = $rows[0];
        $columnMap = [];
        foreach ($headerRow as $colIdx => $headerCell) {
            $normalized = $this->normalizeHeader((string) $headerCell);
            if ($normalized !== '' && isset(self::HEADER_ALIASES[$normalized])) {
                $columnMap[$colIdx] = self::HEADER_ALIASES[$normalized];
            }
        }

        $mappedFields = array_values($columnMap);
        foreach (['nis', 'nama', 'jenis_kelamin'] as $requiredField) {
            if (!in_array($requiredField, $mappedFields, true)) {
                $result['errors'][] = 'Kolom header wajib tidak ditemukan: ' . self::COLUMNS[$requiredField]['label'] . '. Pastikan menggunakan template Excel yang benar.';
            }
        }
        if (!empty($result['errors'])) {
            return $result;
        }

        for ($i = 1; $i < count($rows); $i++) {
            $excelRowNum = $i + 1;
            $rawRow = $rows[$i];

            // Skip completely empty rows
            $isEmpty = true;
            foreach ($rawRow as $val) {
                if ($val !== null && trim((string) $val) !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            if ($isEmpty) {
                continue;
            }

            $data = [];
            foreach ($columnMap as $colIdx => $field) {
                $data[$field] = $rawRow[$colIdx] ?? null;
            }

            $nis = $this->cleanIdentifier($data['nis'] ?? null);
            $nama = $this->cleanString($data['nama'] ?? null);
            if ($autoFormat && $nama !== null) {
                $nama = $this->formatTitleCase($nama);
            }
            $jk = $this->parseJenisKelamin($data['jenis_kelamin'] ?? null);

            $rowErrors = [];
            if ($nis === null) {
                $rowErrors[] = 'NIS wajib diisi';
            }
            if ($nama === null) {
                $rowErrors[] = 'Nama Lengkap wajib diisi';
            }
            if ($jk === null) {
                $rowErrors[] = 'Jenis Kelamin harus L atau P';
            }

            $tanggalLahir = null;
            if (array_key_exists('tanggal_lahir', $data) && $this->cleanString($data['tanggal_lahir']) !== null) {
                $tanggalLahir = $this->parseDate($data['tanggal_lahir']);
                if ($tanggalLahir === null) {
                    $rowErrors[] = 'Format Tanggal Lahir tidak valid (gunakan YYYY-MM-DD)';
                }
            }

            $status = $this->parseEnum($data['status'] ?? null, ['aktif', 'nonaktif', 'lulus', 'pindah']);
            if ($this->cleanString($data['status'] ?? null) !== null && $status === null) {
                $rowErrors[] = 'Status harus salah satu dari: aktif, nonaktif, lulus, pindah';
            }

            $statusAnak = $this->parseEnum($data['status_anak'] ?? null, ['kandung', 'tiri', 'angkat']);
            if ($this->cleanString($data['status_anak'] ?? null) !== null && $statusAnak === null) {
                $rowErrors[] = 'Status Anak harus: kandung, tiri, atau angkat';
            }

            $statusAyah = $this->parseEnum($data['status_ayah'] ?? null, ['masih_hidup', 'sudah_meninggal']);
            if ($this->cleanString($data['status_ayah'] ?? null) !== null && $statusAyah === null) {
                $rowErrors[] = 'Status Ayah harus: masih_hidup atau sudah_meninggal';
            }

            $statusIbu = $this->parseEnum($data['status_ibu'] ?? null, ['masih_hidup', 'sudah_meninggal']);
            if ($this->cleanString($data['status_ibu'] ?? null) !== null && $statusIbu === null) {
                $rowErrors[] = 'Status Ibu harus: masih_hidup atau sudah_meninggal';
            }

            $nik = $this->cleanIdentifier($data['nik'] ?? null);
            if ($nik !== null && strlen($nik) > 16) {
                $rowErrors[] = 'NIK maksimal 16 karakter';
            }

            $nisn = $this->cleanIdentifier($data['nisn'] ?? null);

            $tahunMasuk = null;
            if (array_key_exists('tahun_masuk', $data) && $this->cleanString($data['tahun_masuk']) !== null) {
                $rawTahun = $this->cleanString($data['tahun_masuk']);
                if (is_numeric($rawTahun) && (int) $rawTahun >= 1900 && (int) $rawTahun <= 2100 && (float) $rawTahun == (int) $rawTahun) {
                    $tahunMasuk = (int) $rawTahun;
                } else {
                    $rowErrors[] = 'Tahun Masuk harus berupa tahun 4 digit (1900–2100)';
                }
            }

            if (!empty($rowErrors)) {
                $result['errors'][] = "Baris {$excelRowNum}" . ($nis ? " (NIS {$nis})" : '') . ': ' . implode('; ', $rowErrors) . '.';
                continue;
            }

            $existing = Siswa::where('nis', $nis)->first();

            if ($existing && $mode === 'skip') {
                $result['skipped']++;
                continue;
            }

            // Check unique nisn & nik against OTHER students
            if ($nisn !== null) {
                $dupNisn = Siswa::where('nisn', $nisn)
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->exists();
                if ($dupNisn) {
                    $result['errors'][] = "Baris {$excelRowNum} (NIS {$nis}): NISN {$nisn} sudah digunakan siswa lain.";
                    continue;
                }
            }

            if ($nik !== null) {
                $dupNik = Siswa::where('nik', $nik)
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->exists();
                if ($dupNik) {
                    $result['errors'][] = "Baris {$excelRowNum} (NIS {$nis}): NIK {$nik} sudah digunakan siswa lain.";
                    continue;
                }
            }

            $payload = [
                'nis' => $nis,
                'nama' => $nama,
                'jenis_kelamin' => $jk,
            ];

            if ($nisn !== null) {
                $payload['nisn'] = $nisn;
            }
            if ($nik !== null) {
                $payload['nik'] = $nik;
            }
            if ($tahunMasuk !== null) {
                $payload['tahun_masuk'] = $tahunMasuk;
            }
            if (array_key_exists('tanggal_lahir', $data) && $tanggalLahir !== null) {
                $payload['tanggal_lahir'] = $tanggalLahir;
            }
            if ($status !== null) {
                $payload['status'] = $status;
            } elseif (!$existing) {
                $payload['status'] = 'aktif';
            }
            if ($statusAnak !== null) {
                $payload['status_anak'] = $statusAnak;
            }
            if ($statusAyah !== null) {
                $payload['status_ayah'] = $statusAyah;
            }
            if ($statusIbu !== null) {
                $payload['status_ibu'] = $statusIbu;
            }

            $identifierFields = [
                'no_telp', 'rt', 'rw', 'kode_pos',
                'no_telp_ayah', 'no_telp_ibu', 'no_telp_wali',
            ];

            foreach ($identifierFields as $idf) {
                if (array_key_exists($idf, $data)) {
                    $val = $this->cleanIdentifier($data[$idf]);
                    if ($val !== null) {
                        $payload[$idf] = $val;
                    }
                }
            }

            $stringFields = [
                'nama_panggilan', 'tempat_lahir', 'agama', 'sekolah_asal',
                'alamat', 'alamat_detail', 'desa', 'kecamatan', 'kabupaten',
                'provinsi', 'nama_ayah', 'pendidikan_ayah', 'pekerjaan_ayah',
                'nama_ibu', 'pendidikan_ibu', 'pekerjaan_ibu',
                'nama_wali', 'pendidikan_wali', 'pekerjaan_wali',
            ];

            foreach ($stringFields as $sf) {
                if (array_key_exists($sf, $data)) {
                    $val = $this->cleanString($data[$sf]);
                    if ($val !== null) {
                        if ($autoFormat) {
                            $val = $this->formatTitleCase($val, $this->uppercaseTokensForField($sf));
                        }
                        $payload[$sf] = $val;
                    }
                }
            }

            $intFields = ['anak_ke', 'dari_bersaudara', 'berat_badan', 'tinggi_badan'];
            foreach ($intFields as $if) {
                if (array_key_exists($if, $data)) {
                    $val = $this->cleanString($data[$if]);
                    if ($val !== null && is_numeric($val)) {
                        $payload[$if] = (int) round((float) $val);
                    }
                }
            }

            // Auto-compose alamat singkat if empty and address parts exist
            if (empty($payload['alamat']) && (!$existing || empty($existing->alamat))) {
                $parts = array_filter([
                    $payload['alamat_detail'] ?? null,
                    $payload['desa'] ?? null,
                    $payload['kecamatan'] ?? null,
                    $payload['kabupaten'] ?? null,
                    $payload['provinsi'] ?? null,
                ]);
                if (!empty($parts)) {
                    $payload['alamat'] = implode(', ', $parts);
                }
            }

            // Fill legacy nama_ortu if available
            if (!empty($payload['nama_ayah']) || !empty($payload['nama_ibu']) || !empty($payload['nama_wali'])) {
                $payload['nama_ortu'] = $payload['nama_ayah'] ?? $payload['nama_ibu'] ?? $payload['nama_wali'];
            }

            if ($existing) {
                $existing->update($payload);
                $result['updated']++;
            } else {
                Siswa::create($payload);
                $result['created']++;
            }
        }

        return $result;
    }

    private function writeHeaderRow($sheet, array $headers): void
    {
        foreach ($headers as $colIdx => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '1', $label);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $headerRange = "A1:{$lastCol}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E78'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
    }

    private function finalizeSheetStyling($sheet, int $colCount, int $lastRow): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $tableRange = "A1:{$lastCol}{$lastRow}";

        $sheet->getStyle($tableRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D9D9D9'],
                ],
            ],
        ]);

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastCol}1");

        for ($i = 1; $i <= $colCount; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
    }

    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim($header))) ?? '';
    }

    private function cleanString($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        return $str === '' ? null : $str;
    }

    /**
     * Normalize whitespace and convert text to Title Case (kapital huruf awal),
     * while preserving specified Indonesian abbreviations in uppercase.
     *
     * @param  array<int, string>  $uppercaseTokens
     */
    private function formatTitleCase(?string $value, array $uppercaseTokens = []): ?string
    {
        if ($value === null) {
            return null;
        }

        $collapsed = preg_replace('/\s+/u', ' ', trim($value));
        if ($collapsed === null || $collapsed === '') {
            return null;
        }

        $formatted = mb_convert_case(mb_strtolower($collapsed, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');

        if (!empty($uppercaseTokens)) {
            $pattern = '/(?<![\pL\pN])(' . implode('|', array_map('preg_quote', $uppercaseTokens)) . ')(?![\pL\pN])/iu';
            $formatted = preg_replace_callback($pattern, static fn (array $m) => mb_strtoupper($m[1], 'UTF-8'), $formatted) ?? $formatted;
        }

        return $formatted;
    }

    /**
     * Return Indonesian abbreviations that should stay uppercase for a given field.
     *
     * @return array<int, string>
     */
    private function uppercaseTokensForField(string $field): array
    {
        return match ($field) {
            'sekolah_asal', 'pendidikan_ayah', 'pendidikan_ibu', 'pendidikan_wali' => [
                'SD', 'SDN', 'SDI', 'SDS', 'MI', 'MIN', 'MIS',
                'SMP', 'SMPN', 'SMPS', 'MTS', 'MTSN', 'MTSS',
                'SMA', 'SMAN', 'SMAS', 'SMK', 'SMKN', 'SMKS',
                'MA', 'MAN', 'MAS', 'TK', 'PAUD', 'RA', 'SLB', 'PKBM',
                'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3',
            ],
            'pekerjaan_ayah', 'pekerjaan_ibu', 'pekerjaan_wali' => [
                'PNS', 'TNI', 'POLRI', 'ASN', 'PPPK', 'BUMN', 'BUMD',
            ],
            'alamat', 'alamat_detail', 'provinsi' => [
                'RT', 'RW', 'DKI', 'DIY',
            ],
            default => [],
        };
    }

    private function cleanIdentifier($value): ?string
    {
        if ($value === null) {
            return null;
        }
        // Handle numeric floats/scientific notation if Excel stored digits as float
        if (is_int($value)) {
            $str = (string) $value;
        } elseif (is_float($value)) {
            $str = number_format($value, 0, '', '');
        } else {
            $str = trim((string) $value);
            if ($str !== '' && str_starts_with($str, "'")) {
                $str = ltrim($str, "'");
            }
        }

        return $str === '' ? null : $str;
    }

    private function parseJenisKelamin($value): ?string
    {
        $str = strtolower((string) $this->cleanString($value));
        if ($str === '') {
            return null;
        }
        if (in_array($str, ['l', 'laki-laki', 'laki laki', 'pria', 'm', 'male'], true)) {
            return 'L';
        }
        if (in_array($str, ['p', 'perempuan', 'wanita', 'f', 'female'], true)) {
            return 'P';
        }
        return null;
    }

    private function parseEnum($value, array $allowed): ?string
    {
        $str = $this->cleanString($value);
        if ($str === null) {
            return null;
        }
        $normalized = strtolower(str_replace(' ', '_', $str));
        return in_array($normalized, $allowed, true) ? $normalized : null;
    }

    private function parseDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 1000 && (float) $value < 100000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $value);
        $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'm/d/Y'];
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $str);
                if ($dt !== false && $dt->format($fmt) === $str) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
                // try next format
            }
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
