@extends('layouts.app')

@section('title', 'Dashboard Siswa')
@section('page_title', 'Dashboard Kehadiran Siswa')

@section('page_actions')
    @if ($user->isSekretarisKelas() && $siswa)
        <a href="{{ route('absensi.index', ['kelas_id' => $siswa->kelas_id]) }}" class="btn btn-primary btn-sm">
            <i class="fas fa-clipboard-check mr-1"></i> Kelola Absensi Kelas {{ $siswa->kelas?->nama }}
        </a>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h5 class="font-weight-bold mb-1">{{ $siswa?->nama ?? $user->nama }}</h5>
                <div class="text-muted text-sm">
                    NIS: <strong>{{ $siswa?->nis ?? '-' }}</strong> &bull;
                    Kelas: <strong>{{ $siswa?->kelas?->nama ?? '-' }}</strong> &bull;
                    Wali Kelas: <strong>{{ $siswa?->kelas?->waliKelas?->nama ?? '-' }}</strong>
                </div>
            </div>
            <div class="mt-2 mt-sm-0">
                @if ($user->isSekretarisKelas())
                    <span class="badge badge-primary px-3 py-2">
                        <i class="fas fa-user-shield mr-1"></i> Sekretaris Kelas
                    </span>
                @endif
                @if ($tahunAktif)
                    <span class="badge badge-light border px-3 py-2">
                        TP {{ $tahunAktif->labelLengkap() }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-hadir">
                <div class="card-body">
                    <div class="text-muted text-sm">Total Hadir</div>
                    <h3 class="font-weight-bold text-success mb-0">{{ $ringkasan['hadir'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-sakit">
                <div class="card-body">
                    <div class="text-muted text-sm">Total Sakit</div>
                    <h3 class="font-weight-bold text-warning mb-0">{{ $ringkasan['sakit'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-izin">
                <div class="card-body">
                    <div class="text-muted text-sm">Total Izin</div>
                    <h3 class="font-weight-bold text-info mb-0">{{ $ringkasan['izin'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-alfa">
                <div class="card-body">
                    <div class="text-muted text-sm">Total Alfa</div>
                    <h3 class="font-weight-bold text-danger mb-0">{{ $ringkasan['alfa'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title"><i class="fas fa-history text-primary mr-2"></i> Riwayat Kehadiran Terbaru</h3>
            <a href="{{ route('absensi.riwayat') }}" class="btn btn-sm btn-outline-primary">Lihat Semua Riwayat</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatTerbaru as $item)
                            <tr>
                                <td>{{ $item->tanggal->translatedFormat('l, d F Y') }}</td>
                                <td>@include('partials.status-badge', ['status' => $item->status])</td>
                                <td>{{ $item->keterangan ?? '-' }}</td>
                                <td>{{ $item->pencatat?->nama ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada catatan kehadiran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
