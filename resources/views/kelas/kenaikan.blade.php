@extends('layouts.app')
@section('title', 'Naik Kelas & Kelulusan')
@section('page-title', 'Naik Kelas & Kelulusan')
@section('content')
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header flex-wrap gap-2">
            <h2><i class="fas fa-level-up-alt text-warning"></i> Proses Kenaikan Kelas & Kelulusan</h2>
            <a href="{{ route('kelas.index') }}" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Kelas
            </a>
        </div>
        <div class="card-body">
            <div class="alert alert-light border small mb-4">
                <i class="fas fa-info-circle text-info mr-1"></i>
                Gunakan halaman ini saat berganti <strong>Tahun Pelajaran</strong> (mis. 2025/2026 &rarr; 2026/2027).
                Untuk pergantian semester di tahun yang sama (Ganjil &rarr; Genap), cukup aktifkan semester Genap di menu <strong>Tahun Ajaran</strong> &mdash; kelas &amp; siswa otomatis tetap mengikuti tahun pelajaran tersebut.
            </div>

            <!-- Langkah 1: Pilih Kelas Asal -->
            <form method="GET" action="{{ route('kelas.kenaikan') }}" class="mb-4">
                <div class="form-row align-items-end">
                    <div class="col-md-6 form-group mb-md-0">
                        <label for="asal_kelas_id" class="font-weight-bold">1. Pilih Kelas Asal</label>
                        <select name="asal_kelas_id" id="asal_kelas_id" class="form-control" onchange="this.form.submit()">
                            <option value="">-- Pilih Kelas Asal --</option>
                            @foreach($kelasAsalList as $ka)
                                <option value="{{ $ka->id }}" {{ (string) request('asal_kelas_id') === (string) $ka->id ? 'selected' : '' }}>
                                    {{ $ka->nama }} ({{ $ka->tingkat }}) &mdash; {{ $ka->tahunAjaran?->nama }} ({{ ucfirst($ka->tahunAjaran?->semester ?? '') }}) [{{ $ka->siswa_count }} siswa]
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary btn-block">Muat Siswa</button>
                    </div>
                </div>
            </form>

            @if($selectedAsalKelas)
                <hr>
                @if($asalSiswaList->isEmpty())
                    <div class="alert alert-info mb-0">
                        Tidak ada siswa berstatus <strong>Aktif</strong> di kelas <strong>{{ $selectedAsalKelas->nama }}</strong>.
                    </div>
                @else
                    <form method="POST" action="{{ route('kelas.kenaikan.process') }}">
                        @csrf
                        <input type="hidden" name="asal_kelas_id" value="{{ $selectedAsalKelas->id }}">

                        <div class="row mb-3">
                            <div class="col-md-5 form-group">
                                <label class="font-weight-bold">2. Pilih Aksi</label>
                                <select name="aksi" id="aksiKenaikan" class="form-control" required>
                                    <option value="naik_kelas" {{ $selectedAsalKelas->tingkat !== 'XII' ? 'selected' : '' }}>
                                        Naik Kelas (Pindahkan ke Kelas Tujuan)
                                    </option>
                                    <option value="lulus" {{ $selectedAsalKelas->tingkat === 'XII' ? 'selected' : '' }}>
                                        Luluskan Siswa (Ubah Status Menjadi Lulus)
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-7 form-group" id="tujuanKelasWrap">
                                <label for="tujuan_kelas_id" class="font-weight-bold">
                                    3. Pilih Kelas Tujuan
                                    @if($aktifTa)
                                        <small class="text-muted font-weight-normal">(Tahun Pelajaran Aktif: {{ $aktifTa->nama }})</small>
                                    @endif
                                </label>
                                <select name="tujuan_kelas_id" id="tujuan_kelas_id" class="form-control">
                                    <option value="">-- Pilih Kelas Tujuan --</option>
                                    @foreach($kelasTujuanList as $kt)
                                        <option value="{{ $kt->id }}">
                                            {{ $kt->nama }} ({{ $kt->tingkat }}) &mdash; {{ $kt->tahunAjaran?->nama }} [{{ $kt->siswa_count }}{{ $kt->kapasitas ? '/' . $kt->kapasitas : '' }}]
                                        </option>
                                    @endforeach
                                </select>
                                @if($kelasTujuanList->isEmpty())
                                    <small class="text-danger">Belum ada kelas tujuan di tahun pelajaran aktif. <a href="{{ route('kelas.create') }}">Buat kelas baru</a> terlebih dahulu.</small>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="font-weight-bold">Daftar Siswa Aktif di {{ $selectedAsalKelas->nama }}</span>
                            <span class="text-muted small"><span id="kenaikanSelectedCount">{{ $asalSiswaList->count() }}</span> / {{ $asalSiswaList->count() }} dipilih</span>
                        </div>

                        <div class="table-responsive border rounded mb-3" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                                    <tr>
                                        <th style="width: 36px;" class="text-center">
                                            <input type="checkbox" id="checkAllKenaikan" checked>
                                        </th>
                                        <th>No Absen</th>
                                        <th>NIS</th>
                                        <th>Nama Siswa</th>
                                        <th>Tahun Masuk</th>
                                        <th>JK</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($asalSiswaList as $s)
                                        <tr class="kenaikan-row" style="cursor: pointer;">
                                            <td class="text-center">
                                                <input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}" class="kenaikan-cb" checked>
                                            </td>
                                            <td>{{ $s->pivot->nomor_absen ?? '-' }}</td>
                                            <td>{{ $s->nis }}</td>
                                            <td><strong>{{ $s->nama }}</strong></td>
                                            <td>{{ $s->tahun_masuk ?? '-' }}</td>
                                            <td>{{ $s->jenis_kelamin }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <button type="submit" class="btn btn-primary" id="btnProsesKenaikan">
                            <i class="fas fa-check mr-1"></i> Proses Sekarang
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const aksiSelect = document.getElementById('aksiKenaikan');
    const tujuanWrap = document.getElementById('tujuanKelasWrap');
    const tujuanSelect = document.getElementById('tujuan_kelas_id');
    const checkAll = document.getElementById('checkAllKenaikan');
    const checkboxes = Array.from(document.querySelectorAll('.kenaikan-cb'));
    const rows = Array.from(document.querySelectorAll('.kenaikan-row'));
    const countSpan = document.getElementById('kenaikanSelectedCount');
    const submitBtn = document.getElementById('btnProsesKenaikan');

    function syncAksiUI() {
        if (!aksiSelect || !tujuanWrap) return;
        const isNaik = aksiSelect.value === 'naik_kelas';
        tujuanWrap.style.display = isNaik ? '' : 'none';
        if (tujuanSelect) tujuanSelect.required = isNaik;
    }

    function syncCount() {
        const checkedCount = checkboxes.filter(cb => cb.checked).length;
        if (countSpan) countSpan.textContent = checkedCount;
        if (submitBtn) submitBtn.disabled = checkedCount === 0;
        if (checkAll) checkAll.checked = checkboxes.length > 0 && checkedCount === checkboxes.length;
    }

    aksiSelect?.addEventListener('change', syncAksiUI);
    syncAksiUI();

    rows.forEach(row => {
        const cb = row.querySelector('.kenaikan-cb');
        row.addEventListener('click', function (e) {
            if (e.target !== cb) cb.checked = !cb.checked;
            syncCount();
        });
    });

    checkAll?.addEventListener('change', function () {
        checkboxes.forEach(cb => { cb.checked = checkAll.checked; });
        syncCount();
    });
});
</script>
@endpush
