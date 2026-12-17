@extends('layouts.app')

@section('title', 'Master Data Pengguna')
@section('page_title', 'Master Data Pengguna & Persetujuan Akun')

@section('page_actions')
    @if ($jumlahMenunggu > 0)
        <span class="badge badge-warning px-3 py-2" style="font-size:0.85rem;">
            <i class="fas fa-user-clock mr-1"></i> {{ $jumlahMenunggu }} Akun Menunggu Persetujuan
        </span>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('master.pengguna.index') }}" class="form-inline flex-wrap">
                <label class="mr-2 text-sm font-weight-semibold">Status:</label>
                <select name="status" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">
                    <option value="">Semua Status</option>
                    <option value="menunggu" {{ $status === 'menunggu' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                    <option value="disetujui" {{ $status === 'disetujui' ? 'selected' : '' }}>Sudah Disetujui</option>
                </select>

                <label class="mr-2 text-sm font-weight-semibold">Role:</label>
                <select name="role" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">
                    <option value="">Semua Role</option>
                    <option value="wali_kelas" {{ $role === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                    <option value="guru_piket" {{ $role === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                    <option value="siswa" {{ $role === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Administrator</option>
                </select>

                <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2 mb-2 mb-sm-0" placeholder="Cari nama / email / username...">
                <button type="submit" class="btn btn-sm btn-primary mr-2"><i class="fas fa-search mr-1"></i> Filter</button>
                @if ($status || $role || $cari)
                    <a href="{{ route('master.pengguna.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th style="width:45px;">No</th>
                            <th>Nama Pengguna</th>
                            <th>Email & Username</th>
                            <th>Role</th>
                            <th>Kelas Diampu</th>
                            <th>Metode</th>
                            <th>Status Akun</th>
                            <th class="text-center" style="width:210px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penggunaList as $idx => $u)
                            @php
                                $kelasWaliId = $u->guru?->kelasDiampu?->id ?? $u->guru?->kelas_id;
                                $kelasWaliNama = $u->guru?->kelasDiampu?->nama ?? $u->guru?->kelas?->nama;
                            @endphp
                            <tr class="{{ ! $u->is_approved ? 'table-warning' : '' }}">
                                <td>{{ $idx + 1 }}</td>
                                <td class="font-weight-bold">{{ $u->nama }}</td>
                                <td>
                                    <div>{{ $u->email ?? '-' }}</div>
                                    <small class="text-muted">{{ '@' . $u->username }}</small>
                                </td>
                                <td><span class="badge badge-info">{{ $u->roleLabel() }}</span></td>
                                <td>
                                    @if ($u->isWaliKelas())
                                        @if ($kelasWaliNama)
                                            <span class="badge badge-primary">{{ $kelasWaliNama }}</span>
                                        @else
                                            <span class="text-muted text-xs">Belum ditetapkan</span>
                                        @endif
                                    @elseif ($u->isSiswa() && $u->siswa?->kelas)
                                        <span class="badge badge-light border">{{ $u->siswa->kelas->nama }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($u->google_id)
                                        <span class="badge badge-danger"><i class="fab fa-google mr-1"></i> Google</span>
                                    @else
                                        <span class="badge badge-light border">Email/Username</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($u->is_approved)
                                        <span class="badge-status badge-hadir"><i class="fas fa-check-circle mr-1"></i> Disetujui</span>
                                    @else
                                        <span class="badge-status badge-sakit"><i class="fas fa-clock mr-1"></i> Menunggu Persetujuan</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if (! $u->is_approved)
                                        <button type="button" class="btn btn-xs btn-success mr-1" data-toggle="modal" data-target="#modalApproveUser{{ $u->id }}" title="Setujui Akun">
                                            <i class="fas fa-check mr-1"></i> Setujui
                                        </button>
                                    @endif
                                    <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#modalEditUser{{ $u->id }}" title="Edit Pengguna">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    @if (auth()->id() !== $u->id)
                                        <form action="{{ route('master.pengguna.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun pengguna {{ $u->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>

                            <!-- Modal Setujui Pengguna -->
                            @if (! $u->is_approved)
                                <div class="modal fade" id="modalApproveUser{{ $u->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <form action="{{ route('master.pengguna.approve', $u) }}" method="POST" class="modal-content">
                                            @csrf
                                            @method('PATCH')
                                            <div class="modal-header">
                                                <h5 class="modal-title font-weight-bold">Setujui Akun — {{ $u->nama }}</h5>
                                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                            </div>
                                            <div class="modal-body">
                                                <p class="text-sm text-muted">
                                                    Email: <strong>{{ $u->email ?? '-' }}</strong>
                                                </p>
                                                <div class="form-group">
                                                    <label>Tetapkan Role</label>
                                                    <select name="role" class="form-control">
                                                        <option value="wali_kelas" {{ $u->role === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                                                        <option value="guru_piket" {{ $u->role === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                                                        <option value="siswa" {{ $u->role === 'siswa' ? 'selected' : '' }}>Siswa</option>
                                                        <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Administrator</option>
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label>Kelas Diampu <small class="text-muted">(opsional, khusus Wali Kelas — 1 Wali Kelas = 1 Kelas)</small></label>
                                                    <select name="kelas_id" class="form-control">
                                                        <option value="">-- Tetapkan Nanti / Tidak Mengampu --</option>
                                                        @foreach ($kelasList as $k)
                                                            <option value="{{ $k->id }}" {{ (int) $kelasWaliId === (int) $k->id ? 'selected' : '' }}>
                                                                {{ $k->nama }} {{ $k->waliKelas ? '(Saat ini: ' . $k->waliKelas->nama . ')' : '(Belum ada wali)' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label>NIP Guru <small class="text-muted">(opsional)</small></label>
                                                    <input type="text" name="nip" value="{{ $u->guru?->nip }}" class="form-control" placeholder="Otomatis dibuat jika dikosongkan">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check mr-1"></i> Setujui Akun
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endif

                            <!-- Modal Edit Pengguna -->
                            <div class="modal fade" id="modalEditUser{{ $u->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('master.pengguna.update', $u) }}" method="POST" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold">Edit Pengguna — {{ $u->nama }}</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label>Nama Lengkap</label>
                                                <input type="text" name="nama" value="{{ $u->nama }}" class="form-control" required>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label>Username</label>
                                                    <input type="text" name="username" value="{{ $u->username }}" class="form-control" required>
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label>Email</label>
                                                    <input type="email" name="email" value="{{ $u->email }}" class="form-control">
                                                </div>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group col-md-6">
                                                    <label>Role</label>
                                                    <select name="role" class="form-control" required>
                                                        <option value="wali_kelas" {{ $u->role === 'wali_kelas' ? 'selected' : '' }}>Wali Kelas</option>
                                                        <option value="guru_piket" {{ $u->role === 'guru_piket' ? 'selected' : '' }}>Guru Piket</option>
                                                        <option value="siswa" {{ $u->role === 'siswa' ? 'selected' : '' }}>Siswa</option>
                                                        <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Administrator</option>
                                                    </select>
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label>Kelas Diampu (Wali Kelas)</label>
                                                    <select name="kelas_id" class="form-control">
                                                        <option value="">-- Tidak Mengampu --</option>
                                                        @foreach ($kelasList as $k)
                                                            <option value="{{ $k->id }}" {{ (int) $kelasWaliId === (int) $k->id ? 'selected' : '' }}>
                                                                {{ $k->nama }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="approveCheck{{ $u->id }}" name="is_approved" value="1" {{ $u->is_approved ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="approveCheck{{ $u->id }}">Status Akun Disetujui (Aktif Login)</label>
                                                </div>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label>Kata Sandi Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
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
                                <td colspan="8" class="text-center text-muted py-4">Tidak ada data pengguna yang ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
