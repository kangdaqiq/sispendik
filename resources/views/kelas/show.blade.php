@extends('layouts.app')
@section('title', 'Detail Kelas')
@section('page-title', 'Detail Kelas: ' . $kelas->nama)
@section('content')
    @if($errors->has('siswa_ids'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first('siswa_ids') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header flex-wrap gap-2">
            <div>
                <h2>
                    <i class="fas fa-users" style="color:var(--secondary)"></i>
                    {{ $kelas->nama }} &mdash; Daftar Siswa
                </h2>
                <div class="text-muted small mt-1">
                    T.A: <strong>{{ $kelas->tahunAjaran?->nama }} ({{ ucfirst($kelas->tahunAjaran?->semester ?? '') }})</strong>
                    &bull; Tingkat: <strong>{{ $kelas->tingkat }}</strong>
                    @if($kelas->jurusan)
                        &bull; Jurusan: <strong>{{ $kelas->jurusan->nama }}</strong>
                    @endif
                    @if($kelas->waliKelas)
                        &bull; Wali Kelas: <strong>{{ $kelas->waliKelas->nama }}</strong>
                    @endif
                    &bull; Jumlah: <strong>{{ $kelas->siswa->count() }}{{ $kelas->kapasitas ? ' / ' . $kelas->kapasitas : '' }}</strong> siswa
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#tambahSiswaModal">
                    <i class="fas fa-user-plus mr-1"></i> Tambah Siswa
                </button>
                <a href="{{ route('kelas.index') }}" class="btn btn-outline btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No Absen</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Tahun Masuk</th>
                            <th>JK</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kelas->siswa as $s)
                            <tr>
                                <td class="text-muted">{{ $s->pivot->nomor_absen ?? '-' }}</td>
                                <td>{{ $s->nis }}</td>
                                <td>
                                    <a href="{{ route('siswa.show', $s) }}"><strong>{{ $s->nama }}</strong></a>
                                </td>
                                <td>{{ $s->tahun_masuk ?? '-' }}</td>
                                <td>{{ $s->jenis_kelamin == 'L' ? 'L' : 'P' }}</td>
                                <td>
                                    <span class="badge {{ $s->status === 'aktif' ? 'badge-success' : 'badge-danger' }}">
                                        {{ ucfirst($s->status) }}
                                    </span>
                                </td>
                                <td>
                                    <form action="{{ route('kelas.siswa.destroy', [$kelas, $s]) }}" method="POST"
                                        onsubmit="return confirm('Keluarkan {{ $s->nama }} dari kelas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Keluarkan dari kelas">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-muted" style="text-align:center;padding:32px">
                                    Belum ada siswa di kelas ini. Klik <strong>Tambah Siswa</strong> untuk memasukkan siswa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Siswa ke Kelas -->
    <div class="modal fade" id="tambahSiswaModal" tabindex="-1" role="dialog" aria-labelledby="tambahSiswaModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form action="{{ route('kelas.siswa.store', $kelas) }}" method="POST">
                    @csrf
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="tambahSiswaModalLabel">
                            <i class="fas fa-user-plus mr-1"></i> Tambah Siswa ke {{ $kelas->nama }}
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        @if($availableSiswa->isEmpty())
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle mr-1"></i>
                                Semua siswa aktif sudah masuk ke kelas pada tahun ajaran
                                <strong>{{ $kelas->tahunAjaran?->nama }}</strong>, atau belum ada data siswa aktif.
                            </div>
                        @else
                            <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 0.5rem;">
                                <div class="flex-grow-1" style="min-width: 200px;">
                                    <input type="text" id="filterSiswaText" class="form-control form-control-sm"
                                        placeholder="Cari nama / NIS / NISN...">
                                </div>
                                <div>
                                    <select id="filterTahunMasuk" class="form-control form-control-sm">
                                        <option value="">Semua Tahun Masuk</option>
                                        @foreach($tahunMasukList as $tahun)
                                            <option value="{{ $tahun }}">{{ $tahun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="text-muted small ml-auto">
                                    <span id="selectedSiswaCount">0</span> siswa dipilih
                                </div>
                            </div>

                            <div class="table-responsive border rounded" style="max-height: 380px; overflow-y: auto;">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                                        <tr>
                                            <th style="width: 36px;" class="text-center">
                                                <input type="checkbox" id="checkAllAvailable" title="Pilih semua yang tampil">
                                            </th>
                                            <th>NIS</th>
                                            <th>Nama Siswa</th>
                                            <th>Tahun Masuk</th>
                                            <th>JK</th>
                                        </tr>
                                    </thead>
                                    <tbody id="availableSiswaBody">
                                        @foreach($availableSiswa as $cand)
                                            <tr class="siswa-option-row" style="cursor: pointer;"
                                                data-search="{{ strtolower($cand->nama . ' ' . $cand->nis . ' ' . ($cand->nisn ?? '')) }}"
                                                data-tahun="{{ $cand->tahun_masuk ?? '' }}">
                                                <td class="text-center">
                                                    <input type="checkbox" name="siswa_ids[]" value="{{ $cand->id }}"
                                                        class="siswa-checkbox">
                                                </td>
                                                <td>{{ $cand->nis }}</td>
                                                <td><strong>{{ $cand->nama }}</strong></td>
                                                <td>{{ $cand->tahun_masuk ?? '-' }}</td>
                                                <td>{{ $cand->jenis_kelamin }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Menampilkan siswa berstatus <strong>Aktif</strong> yang belum memiliki kelas di tahun ajaran
                                <strong>{{ $kelas->tahunAjaran?->nama }}</strong>. Nomor absen akan diisi otomatis secara berurutan.
                            </small>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        @if($availableSiswa->isNotEmpty())
                            <button type="submit" class="btn btn-primary btn-sm" id="submitTambahSiswa" disabled>
                                <i class="fas fa-save mr-1"></i> Tambahkan ke Kelas
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('filterSiswaText');
    const tahunSelect = document.getElementById('filterTahunMasuk');
    const checkAll = document.getElementById('checkAllAvailable');
    const countSpan = document.getElementById('selectedSiswaCount');
    const submitBtn = document.getElementById('submitTambahSiswa');
    const rows = Array.from(document.querySelectorAll('.siswa-option-row'));

    if (!rows.length) return;

    function updateSummary() {
        const checked = rows.filter(r => r.querySelector('.siswa-checkbox').checked).length;
        if (countSpan) countSpan.textContent = checked;
        if (submitBtn) submitBtn.disabled = checked === 0;

        const visibleRows = rows.filter(r => r.style.display !== 'none');
        if (checkAll) {
            const visibleChecked = visibleRows.filter(r => r.querySelector('.siswa-checkbox').checked).length;
            checkAll.checked = visibleRows.length > 0 && visibleChecked === visibleRows.length;
        }
    }

    function applyFilter() {
        const term = (searchInput?.value || '').trim().toLowerCase();
        const tahun = tahunSelect?.value || '';

        rows.forEach(row => {
            const matchText = !term || row.dataset.search.includes(term);
            const matchTahun = !tahun || row.dataset.tahun === tahun;
            row.style.display = (matchText && matchTahun) ? '' : 'none';
        });

        updateSummary();
    }

    rows.forEach(row => {
        const cb = row.querySelector('.siswa-checkbox');
        row.addEventListener('click', function (e) {
            if (e.target !== cb) {
                cb.checked = !cb.checked;
            }
            updateSummary();
        });
    });

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            rows.forEach(row => {
                if (row.style.display !== 'none') {
                    row.querySelector('.siswa-checkbox').checked = checkAll.checked;
                }
            });
            updateSummary();
        });
    }

    searchInput?.addEventListener('input', applyFilter);
    tahunSelect?.addEventListener('change', applyFilter);
});
</script>
@endpush
