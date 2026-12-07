@extends('layouts.app')
@section('title', 'Data Kelas')
@section('page-title', 'Data Kelas')
@section('content')
    <div class="card">
        <div class="card-header flex-wrap gap-2">
            <h2><i class="fas fa-door-open" style="color:var(--success)"></i> Daftar Kelas</h2>
            <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                <a href="{{ route('kelas.kenaikan') }}" class="btn btn-warning btn-sm">
                    <i class="fas fa-level-up-alt mr-1"></i> Naik Kelas / Kelulusan
                </a>
                <a href="{{ route('kelas.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i> Tambah Kelas
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="search-row">
                <select name="tahun_ajaran_id" class="form-control" style="max-width: 280px;" onchange="this.form.submit()">
                    @if($aktifTa)
                        <option value="aktif_year" {{ $filter === 'aktif_year' ? 'selected' : '' }}>
                            Tahun Pelajaran Aktif ({{ $aktifTa->nama }})
                        </option>
                    @endif
                    <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
                    @foreach($tahunAjarans->unique('nama') as $t)
                        <option value="{{ $t->id }}" {{ (string) $filter === (string) $t->id ? 'selected' : '' }}>
                            Tahun Pelajaran {{ $t->nama }}
                        </option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                </noscript>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Kelas</th>
                            <th>Tahun Pelajaran</th>
                            <th>Jurusan</th>
                            <th>Wali Kelas</th>
                            <th>Siswa / Kapasitas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kelas as $i => $k)
                            <tr>
                                <td class="text-muted">{{ $kelas->firstItem() + $i }}</td>
                                <td><strong>{{ $k->nama }}</strong> <span class="badge badge-info">{{ $k->tingkat }}</span></td>
                                <td class="text-muted">
                                    {{ $k->tahunAjaran?->nama ?? '-' }}
                                    @if($k->tahunAjaran)
                                        <small>({{ ucfirst($k->tahunAjaran->semester) }})</small>
                                    @endif
                                </td>
                                <td>{{ $k->jurusan?->nama ?? '-' }}</td>
                                <td>{{ $k->waliKelas?->nama ?? '-' }}</td>
                                <td class="text-muted">
                                    <strong>{{ $k->siswa_count ?? 0 }}</strong>{{ $k->kapasitas ? ' / ' . $k->kapasitas : '' }}
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="{{ route('kelas.show', $k) }}" class="btn btn-outline btn-sm" title="Daftar & Tambah Siswa"><i
                                                class="fas fa-users"></i></a>
                                        <a href="{{ route('kelas.edit', $k) }}" class="btn btn-outline btn-sm" title="Edit Kelas"><i
                                                class="fas fa-edit"></i></a>
                                        <form action="{{ route('kelas.destroy', $k) }}" method="POST"
                                            onsubmit="return confirm('Hapus kelas ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus"><i
                                                    class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-muted" style="text-align:center;padding:32px">Belum ada kelas</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $kelas->links() }}</div>
        </div>
    </div>
@endsection
