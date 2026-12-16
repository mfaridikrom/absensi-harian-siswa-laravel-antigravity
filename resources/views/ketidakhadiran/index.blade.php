@extends('layouts.app')

@section('title', 'Informasi Ketidakhadiran Siswa')
@section('page_title', 'Informasi Ketidakhadiran Siswa Hari Ini')

@section('page_actions')
    <span class="badge badge-primary px-3 py-2">
        <i class="far fa-calendar-alt mr-1"></i> {{ $hariIni->translatedFormat('l, d F Y') }}
    </span>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="text-muted text-sm">Total Tidak Hadir Hari Ini</div>
                    <h3 class="font-weight-bold mb-0">{{ $ringkasan['total'] }}</h3>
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
        <div class="card-header">
            <form method="GET" action="{{ route('ketidakhadiran.index') }}" class="form-inline flex-wrap">
                <label class="mr-2 font-weight-semibold text-sm">Filter Kelas:</label>
                <select name="kelas_id" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ (string) $kelasId === (string) $k->id ? 'selected' : '' }}>
                            {{ $k->nama }}
                        </option>
                    @endforeach
                </select>

                <label class="mr-2 font-weight-semibold text-sm">Status:</label>
                <select name="status" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">
                    <option value="">Semua Ketidakhadiran (S/I/A)</option>
                    <option value="sakit" {{ $statusFilter === 'sakit' ? 'selected' : '' }}>Sakit</option>
                    <option value="izin" {{ $statusFilter === 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="alfa" {{ $statusFilter === 'alfa' ? 'selected' : '' }}>Alfa</option>
                </select>

                <button type="submit" class="btn btn-sm btn-primary mr-2">
                    <i class="fas fa-filter mr-1"></i> Terapkan
                </button>
                @if ($kelasId || $statusFilter)
                    <a href="{{ route('ketidakhadiran.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ketidakhadiran as $idx => $item)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $item->siswa?->nis ?? '-' }}</td>
                                <td class="font-weight-bold">{{ $item->siswa?->nama ?? '-' }}</td>
                                <td>{{ $item->kelas?->nama ?? '-' }}</td>
                                <td>@include('partials.status-badge', ['status' => $item->status])</td>
                                <td>{{ $item->keterangan ?? '-' }}</td>
                                <td>{{ $item->pencatat?->nama ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Tidak ada ketidakhadiran siswa yang tercatat pada hari ini ({{ $hariIni->translatedFormat('d F Y') }}).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
