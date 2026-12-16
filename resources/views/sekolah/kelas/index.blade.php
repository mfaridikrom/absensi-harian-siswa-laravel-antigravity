@extends('layouts.app')

@section('title', 'Pengelolaan Kelas')
@section('page_title', 'Pengelolaan Data Kelas')

@section('page_actions')
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahKelas">
        <i class="fas fa-plus mr-1"></i> Tambah Kelas
    </button>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>Nama Kelas</th>
                            <th>Tingkat</th>
                            <th>Wali Kelas</th>
                            <th>Sekretaris Kelas</th>
                            <th class="text-center">Jumlah Siswa</th>
                            <th class="text-center" style="width:180px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kelasList as $idx => $k)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="font-weight-bold">{{ $k->nama }}</td>
                                <td>{{ $k->tingkat }}</td>
                                <td>{{ $k->waliKelas?->nama ?? '-' }}</td>
                                <td>
                                    @if ($k->sekretaris)
                                        <span class="badge badge-info">{{ $k->sekretaris->nama }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $k->siswa_count }}</td>
                                <td class="text-center">
                                    <a href="{{ route('kelas-ampu.index', ['kelas_id' => $k->id]) }}" class="btn btn-xs btn-info mr-1" title="Kelola Sekretaris">
                                        <i class="fas fa-user-shield"></i>
                                    </a>
                                    <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#modalEditKelas{{ $k->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('sekolah.kelas.destroy', $k) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas {{ $k->nama }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEditKelas{{ $k->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('sekolah.kelas.update', $k) }}" method="POST" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold">Edit Kelas — {{ $k->nama }}</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label>Nama Kelas</label>
                                                <input type="text" name="nama" value="{{ $k->nama }}" class="form-control" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Tingkat</label>
                                                <input type="text" name="tingkat" value="{{ $k->tingkat }}" class="form-control" placeholder="Contoh: VII / VIII / X" required>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label>Wali Kelas</label>
                                                <select name="wali_kelas_id" class="form-control">
                                                    <option value="">-- Belum Ditentukan --</option>
                                                    @foreach ($guruList as $g)
                                                        <option value="{{ $g->id }}" {{ $k->wali_kelas_id === $g->id ? 'selected' : '' }}>
                                                            {{ $g->nama }} ({{ $g->nip }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada data kelas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahKelas" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('sekolah.kelas.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Data Kelas</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Kelas</label>
                        <input type="text" name="nama" class="form-control" placeholder="Contoh: VII-A" required>
                    </div>
                    <div class="form-group">
                        <label>Tingkat</label>
                        <input type="text" name="tingkat" class="form-control" placeholder="Contoh: VII (SMP/MTs)" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Wali Kelas</label>
                        <select name="wali_kelas_id" class="form-control">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach ($guruList as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->nip }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
