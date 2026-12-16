@extends('layouts.app')

@section('title', 'Hari Libur')
@section('page_title', 'Pengelolaan Hari Libur (Internal & Nasional)')

@section('page_actions')
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambahLibur">
        <i class="fas fa-plus mr-1"></i> Tambah Hari Libur
    </button>
@endsection

@section('content')
    <!-- Kalender Data Hari Libur -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title">
                <i class="fas fa-calendar-alt text-primary mr-2"></i>
                Kalender Hari Libur — {{ $daftarBulan[$bulan] }} {{ $tahun }}
            </h3>
            <form method="GET" action="{{ route('sekolah.hari-libur.index') }}" class="form-inline mt-2 mt-sm-0">
                <select name="bulan" class="form-control form-control-sm mr-2">
                    @foreach ($daftarBulan as $num => $namaBulan)
                        <option value="{{ $num }}" {{ $bulan === $num ? 'selected' : '' }}>{{ $namaBulan }}</option>
                    @endforeach
                </select>
                <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" class="form-control form-control-sm mr-2" style="width:90px;">
                <button type="submit" class="btn btn-sm btn-primary">Tampilkan</button>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table calendar-table mb-2" id="kalender-hari-libur">
                    <thead>
                        <tr>
                            <th>Senin</th>
                            <th>Selasa</th>
                            <th>Rabu</th>
                            <th>Kamis</th>
                            <th>Jumat</th>
                            <th class="cal-weekend-head">Sabtu</th>
                            <th class="cal-weekend-head">Minggu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kalenderMinggu as $minggu)
                            <tr>
                                @foreach ($minggu as $hari)
                                    <td class="calendar-cell {{ ! $hari['in_month'] ? 'cal-outside' : '' }} {{ $hari['is_weekend'] ? 'cal-weekend' : '' }} {{ $hari['is_today'] ? 'cal-today' : '' }}"
                                        data-calendar-date="{{ $hari['date_key'] }}">
                                        <div class="cal-day-num">{{ $hari['tanggal']->day }}</div>
                                        @foreach ($hari['libur'] as $itemLibur)
                                            <span class="cal-holiday-pill {{ $itemLibur->jenis === 'nasional' ? 'cal-holiday-nasional' : 'cal-holiday-internal' }}">
                                                {{ $itemLibur->keterangan }}
                                            </span>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="text-xs text-muted">
                <span class="badge badge-danger mr-1">Nasional</span> Hari Libur Nasional &nbsp;&bull;&nbsp;
                <span class="badge badge-primary mr-1">Internal</span> Hari Libur Internal Sekolah &nbsp;&bull;&nbsp;
                <span class="badge" style="background:#ffe4e6;color:#9f1239;">Akhir Pekan</span> Sabtu & Minggu
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Hari Libur -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list text-primary mr-2"></i> Daftar Seluruh Hari Libur</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Keterangan</th>
                            <th>Jenis</th>
                            <th class="text-center" style="width:140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($hariLiburList as $idx => $hl)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="font-weight-bold">{{ $hl->tanggal->format('d/m/Y') }}</td>
                                <td>{{ $hl->tanggal->translatedFormat('l') }}</td>
                                <td>{{ $hl->keterangan }}</td>
                                <td>
                                    @if ($hl->jenis === 'nasional')
                                        <span class="badge badge-danger">Nasional</span>
                                    @else
                                        <span class="badge badge-primary">Internal</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#modalEditLibur{{ $hl->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('sekolah.hari-libur.destroy', $hl) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus hari libur {{ $hl->keterangan }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEditLibur{{ $hl->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('sekolah.hari-libur.update', $hl) }}" method="POST" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold">Edit Hari Libur</h5>
                                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label>Tanggal</label>
                                                <input type="date" name="tanggal" value="{{ $hl->tanggal->toDateString() }}" class="form-control" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Keterangan</label>
                                                <input type="text" name="keterangan" value="{{ $hl->keterangan }}" class="form-control" required>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label>Jenis Hari Libur</label>
                                                <select name="jenis" class="form-control" required>
                                                    <option value="nasional" {{ $hl->jenis === 'nasional' ? 'selected' : '' }}>Nasional</option>
                                                    <option value="internal" {{ $hl->jenis === 'internal' ? 'selected' : '' }}>Internal Sekolah</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada data hari libur.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahLibur" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('sekolah.hari-libur.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Hari Libur</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Libur Semester / Hari Kemerdekaan" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Jenis Hari Libur</label>
                        <select name="jenis" class="form-control" required>
                            <option value="nasional">Nasional</option>
                            <option value="internal">Internal Sekolah</option>
                        </select>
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
