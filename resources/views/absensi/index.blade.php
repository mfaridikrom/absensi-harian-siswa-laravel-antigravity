@extends('layouts.app')

@section('title', 'Kelola Absensi')
@section('page_title', 'Kelola Absensi Harian Siswa')

@section('page_actions')
    @if ($tahunAktif)
        <span class="badge badge-primary px-3 py-2">
            TP {{ $tahunAktif->labelLengkap() }}
        </span>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('absensi.index') }}" class="form-inline flex-wrap">
                <label class="mr-2 font-weight-semibold text-sm">Kelas:</label>
                <select name="kelas_id" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ $selectedKelas?->id === $k->id ? 'selected' : '' }}>
                            {{ $k->nama }} ({{ $k->tingkat }})
                        </option>
                    @endforeach
                </select>

                <label class="mr-2 font-weight-semibold text-sm">Tanggal:</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm mr-3 mb-2 mb-sm-0">

                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-sync-alt mr-1"></i> Tampilkan
                </button>
            </form>
        </div>
    </div>

    @if ($hariLibur)
        <div class="alert alert-warning shadow-sm">
            <i class="fas fa-calendar-times mr-2"></i>
            <strong>Perhatian — Hari Libur ({{ ucfirst($hariLibur->jenis) }}):</strong>
            Tanggal {{ $tanggalCarbon->translatedFormat('d F Y') }} adalah <em>{{ $hariLibur->keterangan }}</em>.
        </div>
    @elseif ($tanggalCarbon->isWeekend())
        <div class="alert alert-info shadow-sm">
            <i class="fas fa-info-circle mr-2"></i>
            Tanggal yang dipilih ({{ $tanggalCarbon->translatedFormat('l, d F Y') }}) merupakan akhir pekan.
        </div>
    @endif

    @if ($selectedKelas)
        <div class="card">
            <form action="{{ route('absensi.store') }}" method="POST">
                @csrf
                <input type="hidden" name="kelas_id" value="{{ $selectedKelas->id }}">
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h3 class="card-title">
                            <i class="fas fa-clipboard-check text-primary mr-2"></i>
                            Daftar Siswa Kelas {{ $selectedKelas->nama }} — {{ $tanggalCarbon->translatedFormat('l, d F Y') }}
                        </h3>
                        <div class="text-muted text-xs mt-1">
                            Wali Kelas: {{ $selectedKelas->waliKelas?->nama ?? '-' }} &bull;
                            Sekretaris: {{ $selectedKelas->sekretaris?->nama ?? '-' }}
                        </div>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <button type="button" class="btn btn-sm btn-outline-success mr-2" id="btnSetSemuaHadir">
                            <i class="fas fa-check-double mr-1"></i> Tandai Semua Hadir
                        </button>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-save mr-1"></i> Simpan Absensi
                        </button>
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
                                    <th class="text-center" style="min-width:300px;">Status Kehadiran</th>
                                    <th>Keterangan</th>
                                    <th>Tercatat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($siswaList as $idx => $s)
                                    @php
                                        $existing = $absensiMap->get($s->id);
                                        $currentStatus = old("absensi.{$s->id}.status", $existing?->status ?? 'hadir');
                                        $currentKet = old("absensi.{$s->id}.keterangan", $existing?->keterangan ?? '');
                                    @endphp
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $s->nis }}</td>
                                        <td class="font-weight-bold">
                                            {{ $s->nama }}
                                            @if ($s->is_sekretaris)
                                                <span class="badge badge-info ml-1">Sekretaris</span>
                                            @endif
                                        </td>
                                        <td>{{ $s->jenis_kelamin }}</td>
                                        <td class="text-center">
                                            <div class="d-inline-flex flex-wrap justify-content-center">
                                                @foreach (['hadir' => ['Hadir', 'success'], 'sakit' => ['Sakit', 'warning'], 'izin' => ['Izin', 'info'], 'alfa' => ['Alfa', 'danger']] as $val => [$lbl, $clr])
                                                    <label class="mr-2 mb-0 font-weight-normal cursor-pointer">
                                                        <input type="radio"
                                                               class="radio-absensi-{{ $val }}"
                                                               name="absensi[{{ $s->id }}][status]"
                                                               value="{{ $val }}"
                                                               {{ $currentStatus === $val ? 'checked' : '' }}
                                                               required>
                                                        <span class="badge-status badge-{{ $val }}">{{ $lbl }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text"
                                                   name="absensi[{{ $s->id }}][keterangan]"
                                                   value="{{ $currentKet }}"
                                                   class="form-control form-control-sm"
                                                   placeholder="Keterangan (opsional)">
                                        </td>
                                        <td class="text-xs text-muted">
                                            @if ($existing)
                                                @include('partials.status-badge', ['status' => $existing->status])
                                                <div class="mt-1">oleh {{ $existing->pencatat?->nama ?? '-' }}</div>
                                            @else
                                                <span class="badge-status badge-belum">Belum disimpan</span>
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

                @if ($siswaList->isNotEmpty())
                    <div class="card-footer text-right bg-white" style="border-bottom-left-radius:14px;border-bottom-right-radius:14px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i> Simpan Absensi Kelas {{ $selectedKelas->nama }}
                        </button>
                    </div>
                @endif
            </form>
        </div>
    @else
        <div class="alert alert-info">Belum ada kelas yang tersedia untuk dikelola.</div>
    @endif
@endsection

@push('scripts')
<script>
    document.getElementById('btnSetSemuaHadir')?.addEventListener('click', function () {
        document.querySelectorAll('.radio-absensi-hadir').forEach(function (el) {
            el.checked = true;
        });
    });
</script>
@endpush
