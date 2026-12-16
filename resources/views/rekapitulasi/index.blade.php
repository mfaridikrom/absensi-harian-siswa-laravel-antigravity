@extends('layouts.app')

@section('title', 'Cetak Rekapitulasi Absensi')
@section('page_title', 'Rekapitulasi Absensi Siswa')

@section('page_actions')
    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm no-print">
        <i class="fas fa-print mr-1"></i> Cetak Rekapitulasi
    </button>
@endsection

@section('content')
    <!-- Filter Kelas / Periode / Bulan / Tahun -->
    <div class="card no-print">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('rekapitulasi.index') }}" class="form-row align-items-end" id="formFilterRekap">
                <div class="form-group col-md-2 mb-2">
                    <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Periode Rekap</label>
                    <select name="periode" id="selectPeriode" class="form-control form-control-sm" onchange="toggleFilterInputs()">
                        <option value="harian" {{ $periode === 'harian' ? 'selected' : '' }}>Per Hari</option>
                        <option value="bulanan" {{ $periode === 'bulanan' ? 'selected' : '' }}>Per Bulan</option>
                        <option value="triwulan" {{ $periode === 'triwulan' ? 'selected' : '' }}>Per 3 Bulan</option>
                        <option value="semester" {{ $periode === 'semester' ? 'selected' : '' }}>Per Semester</option>
                    </select>
                </div>

                <div class="form-group col-md-2 mb-2">
                    <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Kelas</label>
                    <select name="kelas_id" class="form-control form-control-sm">
                        @foreach ($kelasList as $k)
                            <option value="{{ $k->id }}" {{ $selectedKelas?->id === $k->id ? 'selected' : '' }}>
                                {{ $k->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-md-2 mb-2 filter-tanggal">
                    <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm">
                </div>

                <div class="form-group col-md-2 mb-2 filter-bulan">
                    <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">
                        {{ $periode === 'triwulan' ? 'Bulan Awal' : 'Bulan' }}
                    </label>
                    <select name="bulan" class="form-control form-control-sm">
                        @foreach ($daftarBulan as $num => $namaBulan)
                            <option value="{{ $num }}" {{ $bulan === $num ? 'selected' : '' }}>{{ $namaBulan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-md-2 mb-2 filter-tahun">
                    <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Tahun</label>
                    <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" class="form-control form-control-sm">
                </div>

                <div class="form-group col-md-3 mb-2 filter-semester">
                    <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Tahun Pelajaran / Semester</label>
                    <select name="tahun_pelajaran_id" class="form-control form-control-sm">
                        @foreach ($tahunPelajaranList as $tp)
                            <option value="{{ $tp->id }}" {{ $selectedTahunPelajaran?->id === $tp->id ? 'selected' : '' }}>
                                {{ $tp->labelLengkap() }} {{ $tp->is_aktif ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group col-md-4 mb-2 d-flex">
                    <button type="submit" class="btn btn-sm btn-primary mr-2">
                        <i class="fas fa-filter mr-1"></i> Tampilkan
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-success">
                        <i class="fas fa-print mr-1"></i> Cetak Rekapitulasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($selectedKelas)
        <div class="card">
            <div class="card-body">
                <!-- Kop Cetak (Hanya Tampil Saat Print) -->
                <div class="print-only text-center mb-3 pb-2" style="border-bottom: 2px solid #0f172a;">
                    <h4 class="font-weight-bold mb-0">REKAPITULASI ABSENSI HARIAN SISWA</h4>
                    <div>Kelas: <strong>{{ $selectedKelas->nama }}</strong> ({{ $selectedKelas->tingkat }}) &bull; Periode: <strong>{{ $judulPeriode }}</strong></div>
                    <small>Wali Kelas: {{ $selectedKelas->waliKelas?->nama ?? '-' }}</small>
                </div>

                <!-- Header Layar -->
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 no-print">
                    <div>
                        <h5 class="font-weight-bold mb-0">
                            Kelas {{ $selectedKelas->nama }} — {{ $judulPeriode }}
                        </h5>
                        <small class="text-muted">Wali Kelas: {{ $selectedKelas->waliKelas?->nama ?? '-' }}</small>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <span class="badge-status badge-hadir mr-1">H: {{ $totalKeseluruhan['hadir'] }}</span>
                        <span class="badge-status badge-sakit mr-1">S: {{ $totalKeseluruhan['sakit'] }}</span>
                        <span class="badge-status badge-izin mr-1">I: {{ $totalKeseluruhan['izin'] }}</span>
                        <span class="badge-status badge-alfa">A: {{ $totalKeseluruhan['alfa'] }}</span>
                    </div>
                </div>

                @if ($periode === 'bulanan')
                    <!-- Matriks Bulanan Tanggal 1-31 -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-teal table-rekap-matrix mb-2" id="tabel-rekap-bulanan">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="width:32px;">No</th>
                                    <th rowspan="2" style="width:78px;">NIS</th>
                                    <th rowspan="2" class="col-nama">Nama Siswa</th>
                                    <th rowspan="2" style="width:32px;">L/P</th>
                                    <th colspan="31">Tanggal</th>
                                    <th colspan="4">Jumlah</th>
                                </tr>
                                <tr>
                                    @for ($d = 1; $d <= 31; $d++)
                                        @php
                                            $col = $kolomTanggal[$d];
                                            $thClass = ! $col['valid']
                                                ? 'col-invalid'
                                                : ($col['libur'] ? 'col-libur' : ($col['is_weekend'] ? 'col-weekend' : ''));
                                            $titleAttr = $col['libur']
                                                ? $col['libur']->keterangan . ' (' . ucfirst($col['libur']->jenis) . ')'
                                                : ($col['valid'] ? $col['hari_nama'] : 'Tidak ada tanggal');
                                        @endphp
                                        <th class="{{ $thClass }}" title="{{ $titleAttr }}">{{ $d }}</th>
                                    @endfor
                                    <th style="background:#059669 !important;">H</th>
                                    <th style="background:#d97706 !important;">S</th>
                                    <th style="background:#0284c7 !important;">I</th>
                                    <th style="background:#dc2626 !important;">A</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rekapRows as $idx => $row)
                                    <tr data-siswa-nis="{{ $row['siswa']->nis }}">
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $row['siswa']->nis }}</td>
                                        <td class="col-nama font-weight-semibold">{{ $row['siswa']->nama }}</td>
                                        <td>{{ $row['siswa']->jenis_kelamin }}</td>
                                        @for ($d = 1; $d <= 31; $d++)
                                            @php
                                                $col = $kolomTanggal[$d];
                                                $kode = $row['harian'][$d];
                                                $tdClass = ! $col['valid']
                                                    ? 'col-invalid'
                                                    : ($col['libur'] ? 'col-libur' : ($col['is_weekend'] ? 'col-weekend' : ''));
                                            @endphp
                                            <td class="{{ $tdClass }}">
                                                @if (! $col['valid'])
                                                    -
                                                @elseif ($kode !== '')
                                                    <span class="kode-cell kode-{{ $kode }}">{{ $kode }}</span>
                                                @elseif ($col['libur'])
                                                    <span class="text-danger font-weight-bold" title="{{ $col['libur']->keterangan }}">L</span>
                                                @endif
                                            </td>
                                        @endfor
                                        <td class="font-weight-bold text-success rekap-count-h">{{ $row['counts']['hadir'] }}</td>
                                        <td class="font-weight-bold text-warning rekap-count-s">{{ $row['counts']['sakit'] }}</td>
                                        <td class="font-weight-bold text-info rekap-count-i">{{ $row['counts']['izin'] }}</td>
                                        <td class="font-weight-bold text-danger rekap-count-a">{{ $row['counts']['alfa'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="39" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if (count($rekapRows) > 0)
                                <tfoot>
                                    <tr class="bg-light font-weight-bold">
                                        <td colspan="35" class="text-right pr-3">Total Kehadiran Kelas:</td>
                                        <td class="text-success">{{ $totalKeseluruhan['hadir'] }}</td>
                                        <td class="text-warning">{{ $totalKeseluruhan['sakit'] }}</td>
                                        <td class="text-info">{{ $totalKeseluruhan['izin'] }}</td>
                                        <td class="text-danger">{{ $totalKeseluruhan['alfa'] }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center text-xs text-muted mt-2">
                        <div>
                            <span class="kode-cell kode-H mr-1">H</span> Hadir &nbsp;
                            <span class="kode-cell kode-S mr-1">S</span> Sakit &nbsp;
                            <span class="kode-cell kode-I mr-1">I</span> Izin &nbsp;
                            <span class="kode-cell kode-A mr-1">A</span> Alfa &nbsp;
                            <span class="px-2 py-1 rounded ml-1" style="background:#ffe4e6;color:#9f1239;">Merah Muda = Akhir Pekan / Hari Libur</span>
                        </div>
                        @if ($hariLiburPeriode->isNotEmpty())
                            <div class="mt-1 mt-sm-0">
                                <strong>Hari Libur Bulan Ini:</strong>
                                @foreach ($hariLiburPeriode as $hl)
                                    <span class="badge badge-light border ml-1">{{ $hl->tanggal->format('d/m') }}: {{ $hl->keterangan }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                @elseif ($periode === 'harian')
                    <!-- Rekap Per Hari -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-teal mb-0">
                            <thead>
                                <tr>
                                    <th style="width:50px;">No</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>L/P</th>
                                    <th>Status Kehadiran</th>
                                    <th>Keterangan</th>
                                    <th>Dicatat Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rekapRows as $idx => $row)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $row['siswa']->nis }}</td>
                                        <td class="font-weight-bold">{{ $row['siswa']->nama }}</td>
                                        <td>{{ $row['siswa']->jenis_kelamin }}</td>
                                        <td>@include('partials.status-badge', ['status' => $row['absensi']?->status])</td>
                                        <td>{{ $row['absensi']?->keterangan ?? '-' }}</td>
                                        <td>{{ $row['absensi']?->pencatat?->nama ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                @else
                    <!-- Rekap Per 3 Bulan & Per Semester -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-teal mb-0">
                            <thead>
                                <tr>
                                    <th style="width:50px;">No</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th class="text-center">L/P</th>
                                    <th class="text-center">Hadir (H)</th>
                                    <th class="text-center">Sakit (S)</th>
                                    <th class="text-center">Izin (I)</th>
                                    <th class="text-center">Alfa (A)</th>
                                    <th class="text-center">Total Hari Tercatat</th>
                                    <th class="text-center">Persentase Hadir</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rekapRows as $idx => $row)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $row['siswa']->nis }}</td>
                                        <td class="font-weight-bold">{{ $row['siswa']->nama }}</td>
                                        <td class="text-center">{{ $row['siswa']->jenis_kelamin }}</td>
                                        <td class="text-center"><span class="badge-status badge-hadir">{{ $row['counts']['hadir'] }}</span></td>
                                        <td class="text-center"><span class="badge-status badge-sakit">{{ $row['counts']['sakit'] }}</span></td>
                                        <td class="text-center"><span class="badge-status badge-izin">{{ $row['counts']['izin'] }}</span></td>
                                        <td class="text-center"><span class="badge-status badge-alfa">{{ $row['counts']['alfa'] }}</span></td>
                                        <td class="text-center font-weight-bold">{{ $row['total'] }}</td>
                                        <td class="text-center font-weight-bold">{{ $row['persentase'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if (count($rekapRows) > 0)
                                <tfoot>
                                    <tr class="bg-light font-weight-bold">
                                        <td colspan="4" class="text-right">Total Keseluruhan:</td>
                                        <td class="text-center text-success">{{ $totalKeseluruhan['hadir'] }}</td>
                                        <td class="text-center text-warning">{{ $totalKeseluruhan['sakit'] }}</td>
                                        <td class="text-center text-info">{{ $totalKeseluruhan['izin'] }}</td>
                                        <td class="text-center text-danger">{{ $totalKeseluruhan['alfa'] }}</td>
                                        <td class="text-center">{{ array_sum($totalKeseluruhan) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endif

                <!-- Blok Tanda Tangan Cetak -->
                <div class="print-only mt-4">
                    <div class="row">
                        <div class="col-8"></div>
                        <div class="col-4 text-center">
                            <div>{{ now()->translatedFormat('d F Y') }}</div>
                            <div class="mb-5">Wali Kelas {{ $selectedKelas->nama }},</div>
                            <div class="font-weight-bold"><u>{{ $selectedKelas->waliKelas?->nama ?? '....................................' }}</u></div>
                            @if ($selectedKelas->waliKelas?->nip)
                                <small>NIP. {{ $selectedKelas->waliKelas->nip }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-info">Belum ada data kelas yang dapat ditampilkan.</div>
    @endif
@endsection

@push('scripts')
<script>
    function toggleFilterInputs() {
        var p = document.getElementById('selectPeriode').value;
        document.querySelectorAll('.filter-tanggal').forEach(el => el.style.display = (p === 'harian') ? '' : 'none');
        document.querySelectorAll('.filter-bulan').forEach(el => el.style.display = (p === 'bulanan' || p === 'triwulan') ? '' : 'none');
        document.querySelectorAll('.filter-tahun').forEach(el => el.style.display = (p === 'bulanan' || p === 'triwulan') ? '' : 'none');
        document.querySelectorAll('.filter-semester').forEach(el => el.style.display = (p === 'semester') ? '' : 'none');
    }
    toggleFilterInputs();
</script>
@endpush
