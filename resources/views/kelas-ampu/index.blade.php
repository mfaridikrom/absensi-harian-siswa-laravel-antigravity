@extends('layouts.app')

@section('title', 'Data Kelas Diampu')
@section('page_title', 'Data Kelas yang Diampu & Sekretaris Kelas')

@section('content')
    @if ($kelasList->count() > 1)
        <div class="card">
            <div class="card-body py-3">
                <form method="GET" action="{{ route('kelas-ampu.index') }}" class="form-inline">
                    <label class="mr-2 font-weight-semibold">Pilih Kelas:</label>
                    <select name="kelas_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        @foreach ($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $selectedKelas?->id === $k->id ? 'selected' : '' }}>
                                {{ $k->nama }} ({{ $k->tingkat }})
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    @endif

    @if ($selectedKelas)
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="card-title">
                        <i class="fas fa-chalkboard text-primary mr-2"></i>
                        Kelas {{ $selectedKelas->nama }} — Tingkat {{ $selectedKelas->tingkat }}
                    </h3>
                    <div class="text-muted text-sm mt-1">
                        Wali Kelas: <strong>{{ $selectedKelas->waliKelas?->nama ?? '-' }}</strong> &bull;
                        Sekretaris Kelas:
                        @if ($selectedKelas->sekretaris)
                            <span class="badge badge-primary">{{ $selectedKelas->sekretaris->nama }}</span>
                        @else
                            <span class="text-danger">Belum ditunjuk</span>
                        @endif
                    </div>
                </div>
                <div class="mt-2 mt-sm-0">
                    @if ($selectedKelas->sekretaris)
                        <form action="{{ route('kelas-ampu.sekretaris', $selectedKelas) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="siswa_id" value="">
                            <button type="submit" class="btn btn-sm btn-outline-danger mr-1">
                                <i class="fas fa-user-times mr-1"></i> Cabut Sekretaris
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('absensi.index', ['kelas_id' => $selectedKelas->id]) }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-clipboard-check mr-1"></i> Kelola Absensi Kelas
                    </a>
                </div>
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
                                <th>Akun Login</th>
                                <th>Peran di Kelas</th>
                                <th class="text-center" style="width:190px;">Penunjukan Sekretaris</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($selectedKelas->siswa->sortBy('nama')->values() as $idx => $s)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $s->nis }}</td>
                                    <td class="font-weight-bold">{{ $s->nama }}</td>
                                    <td>{{ $s->jenis_kelamin }}</td>
                                    <td>{{ $s->user?->username ?? '-' }}</td>
                                    <td>
                                        @if ($s->is_sekretaris)
                                            <span class="badge badge-primary"><i class="fas fa-user-shield mr-1"></i> Sekretaris Kelas</span>
                                        @else
                                            <span class="text-muted">Anggota Siswa</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if (! $s->is_sekretaris)
                                            <form action="{{ route('kelas-ampu.sekretaris', $selectedKelas) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="siswa_id" value="{{ $s->id }}">
                                                <button type="submit" class="btn btn-xs btn-primary">
                                                    <i class="fas fa-user-check mr-1"></i> Tunjuk Sekretaris
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-success font-weight-bold text-sm"><i class="fas fa-check-circle mr-1"></i> Aktif</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-info">Anda belum memiliki kelas yang diampu.</div>
    @endif
@endsection
