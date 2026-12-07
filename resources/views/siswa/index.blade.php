@extends('layouts.app')
@section('title', 'Data Siswa')
@section('page-title', 'Data Siswa')
@section('content')
    @if(session('import_errors'))
        <div class="alert alert-warning alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="fas fa-exclamation-triangle mr-1"></i> Catatan Import ({{ count(session('import_errors')) }} baris bermasalah)</h5>
            <ul class="mb-0 pl-3" style="max-height: 220px; overflow-y: auto;">
                @foreach(session('import_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($errors->has('file') || $errors->has('mode'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first('file') ?: $errors->first('mode') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header flex-wrap gap-2">
            <h2><i class="fas fa-user-graduate" style="color:var(--primary-light)"></i> Daftar Siswa</h2>
            <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                <a href="{{ route('siswa.export', request()->query()) }}" class="btn btn-success btn-sm">
                    <i class="fas fa-file-excel mr-1"></i> Export Excel
                </a>
                <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#importSiswaModal">
                    <i class="fas fa-file-upload mr-1"></i> Import Excel
                </button>
                <a href="{{ route('siswa.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i> Tambah Siswa
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="search-row">
                <div class="search-input">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Cari nama / NIS / NISN / NIK..." value="{{ request('search') }}">
                </div>
                <select name="tahun_masuk" class="form-control" style="width:160px">
                    <option value="">Semua Tahun Masuk</option>
                    @foreach($tahunMasukList ?? [] as $tahun)
                        <option value="{{ $tahun }}" {{ request('tahun_masuk') == $tahun ? 'selected' : '' }}>{{ $tahun }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-control" style="width:160px">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('status') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    <option value="lulus" {{ request('status') == 'lulus' ? 'selected' : '' }}>Lulus</option>
                    <option value="pindah" {{ request('status') == 'pindah' ? 'selected' : '' }}>Pindah</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
            </form>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>JK</th>
                            <th>Kelas</th>
                            <th>Tahun Masuk</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siswa as $i => $s)
                            <tr>
                                <td class="text-muted">{{ $siswa->firstItem() + $i }}</td>
                                <td>{{ $s->nis }}</td>
                                <td><strong>{{ $s->nama }}</strong></td>
                                <td>{{ $s->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                                <td class="text-muted">{{ $s->kelasAktif()?->nama ?? '-' }}</td>
                                <td>{{ $s->tahun_masuk ?? '-' }}</td>
                                <td>
                                    <span
                                        class="badge {{ match ($s->status) { 'aktif' => 'badge-success', 'lulus' => 'badge-info', default => 'badge-danger'} }}">
                                        {{ ucfirst($s->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="{{ route('siswa.show', $s) }}" class="btn btn-outline btn-sm" title="Detail"><i
                                                class="fas fa-eye"></i></a>
                                        <a href="{{ route('siswa.edit', $s) }}" class="btn btn-outline btn-sm" title="Edit"><i
                                                class="fas fa-edit"></i></a>
                                        <form action="{{ route('siswa.destroy', $s) }}" method="POST"
                                            onsubmit="return confirm('Hapus siswa ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm"><i
                                                    class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-muted" style="text-align:center;padding:32px">Tidak ada data siswa
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $siswa->links() }}</div>
        </div>
    </div>

    <!-- Modal Import Excel Siswa -->
    <div class="modal fade" id="importSiswaModal" tabindex="-1" role="dialog" aria-labelledby="importSiswaModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('siswa.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title" id="importSiswaModalLabel">
                            <i class="fas fa-file-excel mr-1"></i> Import Data Siswa dari Excel
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border small mb-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                                <span>Gunakan template resmi agar format kolom sesuai.</span>
                                <a href="{{ route('siswa.template') }}" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-download mr-1"></i> Download Template
                                </a>
                            </div>
                            <hr class="my-2">
                            <ul class="mb-0 pl-3 text-muted">
                                <li>Kolom wajib: <strong>NIS</strong>, <strong>Nama Lengkap</strong>, dan <strong>Jenis Kelamin (L/P)</strong>.</li>
                                <li>Format file yang didukung: <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code> (maks. 5 MB).</li>
                                <li>File hasil <strong>Export Excel</strong> juga bisa langsung diedit lalu di-import kembali.</li>
                            </ul>
                        </div>

                        <div class="form-group">
                            <label for="importFile">Pilih File Excel <span class="text-danger">*</span></label>
                            <input type="file" name="file" id="importFile" class="form-control-file border rounded p-2"
                                accept=".xlsx,.xls,.csv" required>
                        </div>

                        <div class="form-group">
                            <label for="importMode">Jika NIS sudah terdaftar</label>
                            <select name="mode" id="importMode" class="form-control">
                                <option value="upsert">Perbarui data siswa yang sudah ada (Update)</option>
                                <option value="skip">Lewati baris tersebut (Hanya tambah baru)</option>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <input type="hidden" name="auto_format" value="0">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="auto_format" id="importAutoFormat"
                                    class="custom-control-input" value="1" checked>
                                <label class="custom-control-label" for="importAutoFormat">
                                    Auto-format kapital huruf awal (Title Case)
                                </label>
                            </div>
                            <small class="form-text text-muted">
                                Merapikan tulisan seperti nama, alamat, dan sekolah asal (contoh: <code>BUDI SANTOSO</code> &rarr; <code>Budi Santoso</code>).
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info btn-sm">
                            <i class="fas fa-upload mr-1"></i> Mulai Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection