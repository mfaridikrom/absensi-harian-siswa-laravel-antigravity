@extends('layouts.app')

@section('title', 'Riwayat Absensi Saya')
@section('page_title', 'Riwayat Absensi Saya')

@section('content')
    <div class="row">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-hadir">
                <div class="card-body">
                    <div class="text-muted text-sm">Hadir</div>
                    <h3 class="font-weight-bold text-success mb-0">{{ $ringkasan['hadir'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-sakit">
                <div class="card-body">
                    <div class="text-muted text-sm">Sakit</div>
                    <h3 class="font-weight-bold text-warning mb-0">{{ $ringkasan['sakit'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-izin">
                <div class="card-body">
                    <div class="text-muted text-sm">Izin</div>
                    <h3 class="font-weight-bold text-info mb-0">{{ $ringkasan['izin'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card stat-alfa">
                <div class="card-body">
                    <div class="text-muted text-sm">Alfa</div>
                    <h3 class="font-weight-bold text-danger mb-0">{{ $ringkasan['alfa'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h3 class="card-title">
                    <i class="fas fa-user-graduate text-primary mr-2"></i>
                    {{ $siswa->nama }} (NIS: {{ $siswa->nis }} — Kelas {{ $siswa->kelas?->nama ?? '-' }})
                </h3>
            </div>
            <form method="GET" action="{{ route('absensi.riwayat') }}" class="form-inline mt-2 mt-sm-0">
                <select name="bulan" class="form-control form-control-sm mr-2">
                    <option value="">Semua Bulan</option>
                    @foreach ($daftarBulan as $num => $namaBulan)
                        <option value="{{ $num }}" {{ $bulan === $num ? 'selected' : '' }}>{{ $namaBulan }}</option>
                    @endforeach
                </select>
                <input type="number" name="tahun" value="{{ $tahun }}" placeholder="Tahun" min="2000" max="2100" class="form-control form-control-sm mr-2" style="width:95px;">
                <button type="submit" class="btn btn-sm btn-primary mr-1">Filter</button>
                @if ($bulan || $tahun)
                    <a href="{{ route('absensi.riwayat') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Tahun Pelajaran</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatList as $idx => $item)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="font-weight-bold">{{ $item->tanggal->format('d/m/Y') }}</td>
                                <td>{{ $item->tanggal->translatedFormat('l') }}</td>
                                <td>{{ $item->tahunPelajaran?->labelLengkap() ?? '-' }}</td>
                                <td>@include('partials.status-badge', ['status' => $item->status])</td>
                                <td>{{ $item->keterangan ?? '-' }}</td>
                                <td>{{ $item->pencatat?->nama ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat kehadiran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
