@extends('layouts.app')

@section('title', 'Tahun Pelajaran')
@section('page_title', 'Pengelolaan Tahun Pelajaran')

@section('page_actions')
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahTP">
        <i class="fas fa-plus mr-1"></i> Tambah Tahun Pelajaran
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
                            <th>Tahun Pelajaran</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th class="text-center" style="width:200px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tahunPelajaranList as $idx => $tp)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="font-weight-bold">{{ $tp->nama }}</td>
                                <td>{{ ucfirst($tp->semester) }}</td>
                                <td>
                                    @if ($tp->is_aktif)
                                        <span class="badge-status badge-hadir"><i class="fas fa-check-circle mr-1"></i> Aktif</span>
                                    @else
                                        <span class="badge-status badge-belum">Tidak Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if (! $tp->is_aktif)
                                        <form action="{{ route('sekolah.tahun-pelajaran.activate', $tp) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-xs btn-success mr-1" title="Aktifkan">
                                                <i class="fas fa-check"></i> Aktifkan
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#modalEditTP{{ $tp->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    @if (! $tp->is_aktif)
                                        <form action="{{ route('sekolah.tahun-pelajaran.destroy', $tp) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus tahun pelajaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEditTP{{ $tp->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('sekolah.tahun-pelajaran.update', $tp) }}" method="POST" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold">Edit Tahun Pelajaran</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label>Nama Tahun Pelajaran</label>
                                                <input type="text" name="nama" value="{{ $tp->nama }}" class="form-control" placeholder="Contoh: 2026/2027" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Semester</label>
                                                <select name="semester" class="form-control" required>
                                                    <option value="ganjil" {{ $tp->semester === 'ganjil' ? 'selected' : '' }}>Ganjil</option>
                                                    <option value="genap" {{ $tp->semester === 'genap' ? 'selected' : '' }}>Genap</option>
                                                </select>
                                            </div>
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="aktifEdit{{ $tp->id }}" name="is_aktif" value="1" {{ $tp->is_aktif ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="aktifEdit{{ $tp->id }}">Jadikan Tahun Pelajaran Aktif</label>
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
                                <td colspan="5" class="text-center text-muted py-4">Belum ada data tahun pelajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahTP" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('sekolah.tahun-pelajaran.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Tahun Pelajaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Tahun Pelajaran</label>
                        <input type="text" name="nama" class="form-control" placeholder="Contoh: 2026/2027" required>
                    </div>
                    <div class="form-group">
                        <label>Semester</label>
                        <select name="semester" class="form-control" required>
                            <option value="ganjil">Ganjil</option>
                            <option value="genap">Genap</option>
                        </select>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="aktifBaru" name="is_aktif" value="1" checked>
                        <label class="custom-control-label" for="aktifBaru">Jadikan Tahun Pelajaran Aktif</label>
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
