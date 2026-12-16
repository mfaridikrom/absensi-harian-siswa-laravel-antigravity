@extends('layouts.app')

@section('title', 'Profil Akun')
@section('page_title', 'Profil Akun Pengguna')

@section('content')
    <div class="row">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body py-4">
                    @php $inisial = strtoupper(substr(trim($user->nama), 0, 1)); @endphp
                    @if ($user->fotoUrl())
                        <img src="{{ $user->fotoUrl() }}" alt="Foto Profil" class="avatar-circle mb-3 shadow-sm" style="width:105px;height:105px;">
                    @else
                        <div class="avatar-circle mb-3 mx-auto shadow-sm" style="width:105px;height:105px;font-size:2.2rem;">
                            {{ $inisial }}
                        </div>
                    @endif

                    <h5 class="font-weight-bold mb-1">{{ $user->nama }}</h5>
                    <span class="badge badge-primary px-3 py-1 mb-2">{{ $user->roleLabel() }}</span>
                    <div class="text-muted text-sm">{{ '@' . $user->username }}</div>
                    @if ($user->email)
                        <div class="text-muted text-xs mt-1">{{ $user->email }}</div>
                    @endif

                    @if ($user->siswa)
                        <hr>
                        <div class="text-sm text-left px-2">
                            <div><strong>NIS:</strong> {{ $user->siswa->nis }}</div>
                            <div><strong>Kelas:</strong> {{ $user->siswa->kelas?->nama ?? '-' }}</div>
                        </div>
                    @elseif ($user->guru)
                        <hr>
                        <div class="text-sm text-left px-2">
                            <div><strong>NIP:</strong> {{ $user->guru->nip }}</div>
                            <div><strong>Kelas Diampu:</strong> {{ $user->guru->kelas?->nama ?? '-' }}</div>
                        </div>
                    @endif

                    @if ($user->foto)
                        <hr>
                        <form action="{{ route('profil.hapus-foto') }}" method="POST" onsubmit="return confirm('Hapus foto profil saat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger">
                                <i class="fas fa-trash mr-1"></i> Hapus Foto Profil
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-user-edit text-primary mr-2"></i> Edit Profil, Akun & Foto Profil</h3>
                </div>
                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" class="form-control" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Username</label>
                                <input type="text" name="username" value="{{ old('username', $user->username) }}" class="form-control" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Email</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" placeholder="email@sekolah.sch.id">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Foto Profil <small class="text-muted">(JPG, PNG, WEBP maks. 2MB)</small></label>
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control-file">
                        </div>

                        <hr>
                        <h6 class="font-weight-bold text-muted mb-3">Ubah Kata Sandi <small>(kosongkan jika tidak ingin mengubah)</small></h6>

                        <div class="form-group">
                            <label>Kata Sandi Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Wajib diisi jika mengganti kata sandi">
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6 mb-0">
                                <label>Kata Sandi Baru</label>
                                <input type="password" name="password" class="form-control" minlength="6">
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label>Konfirmasi Kata Sandi Baru</label>
                                <input type="password" name="password_confirmation" class="form-control" minlength="6">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-right" style="border-bottom-left-radius:14px;border-bottom-right-radius:14px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
