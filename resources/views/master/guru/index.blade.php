@extends('layouts.app')

@section('title', 'Master Data Guru')
@section('page_title', 'Master Data Guru')

@section('page_actions')
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahGuru">
        <i class="fas fa-plus mr-1"></i> Tambah Guru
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
                            <th>NIP</th>
                            <th>Nama Guru</th>
                            <th>Wali Kelas</th>
                            <th>Kelas Diampu</th>
                            <th>Role Akun</th>
                            <th>Username</th>
                            <th class="text-center" style="width:140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guruList as $idx => $g)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $g->nip }}</td>
                                <td class="font-weight-bold">{{ $g->nama }}</td>
                                <td>
                                    @if ($g->is_wali_kelas)
                                        <span class="badge badge-success">Ya</span>
                                    @else
                                        <span class="badge badge-secondary">Tidak</span>
                                    @endif
                                </td>
                                <td>{{ $g->kelasDiampu?->nama ?? $g->kelas?->nama ?? '-' }}</td>
                                <td>
                                    @if ($g->user)
                                        <span class="badge badge-info">{{ $g->user->roleLabel() }}</span>
                                    @else
                                        <span class="text-muted text-sm">Tanpa Akun</span>
                                    @endif
                                </td>
                                <td>{{ $g->user?->username ?? '-' }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#modalEditGuru{{ $g->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('master.guru.destroy', $g) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data guru {{ $g->nama }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Modal Edit Guru -->
                            <div class="modal fade" id="modalEditGuru{{ $g->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('master.guru.update', $g) }}" method="POST" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold">Edit Guru — {{ $g->nama }}</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label>NIP</label>
                                                <input type="text" name="nip" value="{{ $g->nip }}" class="form-control" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Nama Lengkap</label>
                                                <input type="text" name="nama" value="{{ $g->nama }}" class="form-control" required>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label>Peran Akun</label>
                                                    @php $curRole = $g->user?->role ?? 'tanpa_akun'; @endphp
                                                    <select name="role_akun" class="form-control">
                                                        <option value="tanpa_akun" {{ $curRole === 'tanpa_akun' ? 'selected' : '' }}>Tanpa Akun Login</option>
                                                        <option value="wali_kelas" {{ $curRole === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                                                        <option value="guru_piket" {{ $curRole === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                                                    </select>
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label>Kelas Diampu (Wali Kelas)</label>
                                                    <select name="kelas_id" class="form-control">
                                                        <option value="">-- Tidak Mengampu --</option>
                                                        @foreach ($kelasList as $k)
                                                            <option value="{{ $k->id }}" {{ ($g->kelas_id === $k->id || $g->kelasDiampu?->id === $k->id) ? 'selected' : '' }}>
                                                                {{ $k->nama }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="waliEdit{{ $g->id }}" name="is_wali_kelas" value="1" {{ $g->is_wali_kelas ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="waliEdit{{ $g->id }}">Status Wali Kelas</label>
                                                </div>
                                            </div>
                                            <hr>
                                            <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label>Username</label>
                                                    <input type="text" name="username" value="{{ $g->user?->username }}" class="form-control">
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label>Email</label>
                                                    <input type="email" name="email" value="{{ $g->user?->email }}" class="form-control">
                                                </div>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label>Password Baru <small class="text-muted">(kosongkan jika tetap)</small></label>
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
                                <td colspan="8" class="text-center text-muted py-4">Belum ada data guru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Guru -->
    <div class="modal fade" id="modalTambahGuru" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('master.guru.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Data Guru</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>NIP</label>
                        <input type="text" name="nip" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Peran Akun</label>
                            <select name="role_akun" class="form-control">
                                <option value="tanpa_akun">Tanpa Akun Login</option>
                                <option value="wali_kelas">Wali Kelas</option>
                                <option value="guru_piket">Guru Piket</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Kelas Diampu (Wali Kelas)</label>
                            <select name="kelas_id" class="form-control">
                                <option value="">-- Tidak Mengampu --</option>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="waliBaru" name="is_wali_kelas" value="1">
                            <label class="custom-control-label" for="waliBaru">Status Wali Kelas</label>
                        </div>
                    </div>
                    <hr>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" placeholder="Isi jika menggunakan akun">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Password <small class="text-muted">(default = NIP jika dikosongkan)</small></label>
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
