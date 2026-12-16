@extends('layouts.app')

@section('title', 'Master Data Siswa')
@section('page_title', 'Master Data Siswa')

@section('page_actions')
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahSiswa">
        <i class="fas fa-plus mr-1"></i> Tambah Siswa
    </button>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('master.siswa.index') }}" class="form-inline flex-wrap">
                <label class="mr-2 text-sm font-weight-semibold">Kelas:</label>
                <select name="kelas_id" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ (string) $kelasId === (string) $k->id ? 'selected' : '' }}>
                            {{ $k->nama }}
                        </option>
                    @endforeach
                </select>

                <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2 mb-2 mb-sm-0" placeholder="Cari nama / NIS...">
                <button type="submit" class="btn btn-sm btn-primary mr-2"><i class="fas fa-search mr-1"></i> Filter</button>
                @if ($kelasId || $cari)
                    <a href="{{ route('master.siswa.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>L/P</th>
                            <th>Kelas</th>
                            <th>Sekretaris</th>
                            <th>Akun Login</th>
                            <th class="text-center" style="width:140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($siswaList as $idx => $s)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $s->nis }}</td>
                                <td class="font-weight-bold">{{ $s->nama }}</td>
                                <td>{{ $s->jenis_kelamin }}</td>
                                <td>{{ $s->kelas?->nama ?? '-' }}</td>
                                <td>
                                    @if ($s->is_sekretaris)
                                        <span class="badge badge-primary"><i class="fas fa-user-shield mr-1"></i> Sekretaris</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($s->user)
                                        <span class="badge badge-light border">{{ $s->user->username }}</span>
                                    @else
                                        <span class="text-muted text-sm">Belum ada</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#modalEditSiswa{{ $s->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('master.siswa.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data siswa {{ $s->nama }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Modal Edit Siswa -->
                            <div class="modal fade" id="modalEditSiswa{{ $s->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('master.siswa.update', $s) }}" method="POST" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold">Edit Siswa — {{ $s->nama }}</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label>NIS</label>
                                                <input type="text" name="nis" value="{{ $s->nis }}" class="form-control" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Nama Lengkap</label>
                                                <input type="text" name="nama" value="{{ $s->nama }}" class="form-control" required>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label>Kelas</label>
                                                    <select name="kelas_id" class="form-control" required>
                                                        @foreach ($kelasList as $k)
                                                            <option value="{{ $k->id }}" {{ $s->kelas_id === $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label>Jenis Kelamin</label>
                                                    <select name="jenis_kelamin" class="form-control" required>
                                                        <option value="L" {{ $s->jenis_kelamin === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                                        <option value="P" {{ $s->jenis_kelamin === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="sekretarisEdit{{ $s->id }}" name="is_sekretaris" value="1" {{ $s->is_sekretaris ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="sekretarisEdit{{ $s->id }}">Tunjuk sebagai Sekretaris Kelas</label>
                                                </div>
                                            </div>
                                            <hr>
                                            <h6 class="font-weight-bold text-muted">Akun Login Siswa (Opsional)</h6>
                                            <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label>Username</label>
                                                    <input type="text" name="username" value="{{ $s->user?->username }}" class="form-control" placeholder="Username login">
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label>Email</label>
                                                    <input type="email" name="email" value="{{ $s->user?->email }}" class="form-control" placeholder="Email (opsional)">
                                                </div>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label>Password Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                                                <input type="password" name="password" class="form-control" minlength="6">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Belum ada data siswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Siswa -->
    <div class="modal fade" id="modalTambahSiswa" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('master.siswa.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Data Siswa</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>NIS</label>
                        <input type="text" name="nis" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Kelas</label>
                            <select name="kelas_id" class="form-control" required>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="form-control" required>
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="sekretarisBaru" name="is_sekretaris" value="1">
                            <label class="custom-control-label" for="sekretarisBaru">Tunjuk sebagai Sekretaris Kelas</label>
                        </div>
                    </div>
                    <hr>
                    <h6 class="font-weight-bold text-muted">Akun Login Siswa (Opsional)</h6>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" placeholder="Isi untuk buat akun">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Password <small class="text-muted">(default = NIS jika dikosongkan)</small></label>
                        <input type="password" name="password" class="form-control" minlength="6">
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
