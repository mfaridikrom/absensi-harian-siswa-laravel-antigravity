@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Ringkasan Kehadiran')

@section('page_actions')
    @if ($tahunAktif)
        <span class="badge badge-primary px-3 py-2" style="font-size: 0.85rem;">
            <i class="fas fa-calendar-check mr-1"></i> TP {{ $tahunAktif->labelLengkap() }}
        </span>
    @endif
@endsection

@section('content')
    @if ($liburHariIni)
        <div class="alert alert-warning shadow-sm">
            <i class="fas fa-calendar-day mr-2"></i>
            <strong>Hari Libur ({{ ucfirst($liburHariIni->jenis) }}):</strong>
            Hari ini ({{ $hariIni->translatedFormat('d F Y') }}) tercatat sebagai <em>{{ $liburHariIni->keterangan }}</em>.
        </div>
    @endif

    @if ($user->isAdmin())
        <div class="row">
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm font-weight-semibold">Total Siswa</div>
                            <h3 class="font-weight-bold mb-0">{{ $statistikMaster['total_siswa'] }}</h3>
                        </div>
                        <i class="fas fa-user-graduate fa-2x text-primary opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm font-weight-semibold">Total Guru</div>
                            <h3 class="font-weight-bold mb-0">{{ $statistikMaster['total_guru'] }}</h3>
                        </div>
                        <i class="fas fa-chalkboard-teacher fa-2x text-primary opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm font-weight-semibold">Total Kelas</div>
                            <h3 class="font-weight-bold mb-0">{{ $statistikMaster['total_kelas'] }}</h3>
                        </div>
                        <i class="fas fa-door-open fa-2x text-primary opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Ringkasan Kehadiran Hari Ini -->
    <div class="row">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-hadir">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm">Hadir Hari Ini</div>
                            <h3 class="font-weight-bold text-success mb-0">{{ $ringkasanHariIni['hadir'] }}</h3>
                        </div>
                        <span class="badge-status badge-hadir">H</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-sakit">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm">Sakit Hari Ini</div>
                            <h3 class="font-weight-bold text-warning mb-0">{{ $ringkasanHariIni['sakit'] }}</h3>
                        </div>
                        <span class="badge-status badge-sakit">S</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-izin">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm">Izin Hari Ini</div>
                            <h3 class="font-weight-bold text-info mb-0">{{ $ringkasanHariIni['izin'] }}</h3>
                        </div>
                        <span class="badge-status badge-izin">I</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-alfa">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted text-sm">Alfa Hari Ini</div>
                            <h3 class="font-weight-bold text-danger mb-0">{{ $ringkasanHariIni['alfa'] }}</h3>
                        </div>
                        <span class="badge-status badge-alfa">A</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Ringkasan Kehadiran per Kelas Hari Ini -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title">
                <i class="fas fa-clipboard-list text-primary mr-2"></i>
                Ringkasan Kehadiran Kelas — {{ $hariIni->translatedFormat('l, d F Y') }}
            </h3>
            <div>
                @if ($user->isWaliKelas())
                    <a href="{{ route('kelas-ampu.index') }}" class="btn btn-sm btn-outline-primary mr-1">
                        <i class="fas fa-user-shield mr-1"></i> Sekretaris Kelas
                    </a>
                @endif
                <a href="{{ route('ketidakhadiran.index') }}" class="btn btn-sm btn-outline-secondary mr-1">
                    <i class="fas fa-user-clock mr-1"></i> Ketidakhadiran Hari Ini
                </a>
                <a href="{{ route('absensi.index') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit mr-1"></i> Kelola Absensi
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Tingkat</th>
                            <th>Wali Kelas</th>
                            <th>Sekretaris Kelas</th>
                            <th class="text-center">Jumlah Siswa</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Sakit</th>
                            <th class="text-center">Izin</th>
                            <th class="text-center">Alfa</th>
                            <th class="text-center">Belum Diisi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapPerKelas as $row)
                            <tr>
                                <td class="font-weight-bold">{{ $row['kelas']->nama }}</td>
                                <td>{{ $row['kelas']->tingkat }}</td>
                                <td>{{ $row['kelas']->waliKelas?->nama ?? '-' }}</td>
                                <td>
                                    @if ($row['kelas']->sekretaris)
                                        <span class="badge badge-info">{{ $row['kelas']->sekretaris->nama }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row['kelas']->siswa_count }}</td>
                                <td class="text-center"><span class="badge-status badge-hadir">{{ $row['hadir'] }}</span></td>
                                <td class="text-center"><span class="badge-status badge-sakit">{{ $row['sakit'] }}</span></td>
                                <td class="text-center"><span class="badge-status badge-izin">{{ $row['izin'] }}</span></td>
                                <td class="text-center"><span class="badge-status badge-alfa">{{ $row['alfa'] }}</span></td>
                                <td class="text-center">
                                    @if ($row['belum'] > 0)
                                        <span class="badge-status badge-belum">{{ $row['belum'] }}</span>
                                    @else
                                        <span class="text-success font-weight-bold"><i class="fas fa-check"></i> Lengkap</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('absensi.index', ['kelas_id' => $row['kelas']->id]) }}" class="btn btn-xs btn-primary">
                                        <i class="fas fa-clipboard-check mr-1"></i> Input
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">Belum ada data kelas yang diampu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
