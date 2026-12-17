@extends('layouts.app')

@section('title', 'Import Data Absensi')
@section('page_title', 'Import Data Absensi Siswa (Excel / CSV)')

@section('page_actions')
    @if ($selectedKelas)
        <a href="{{ route('import-absensi.template', ['format' => 'xlsx', 'kelas_id' => $selectedKelas->id]) }}" class="btn btn-sm btn-success mr-1">
            <i class="fas fa-file-excel mr-1"></i> Unduh Template Excel (.xlsx)
        </a>
        <a href="{{ route('import-absensi.template', ['format' => 'csv', 'kelas_id' => $selectedKelas->id]) }}" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-file-csv mr-1"></i> Unduh Template CSV (.csv)
        </a>
    @else
        <a href="{{ route('import-absensi.template', ['format' => 'xlsx']) }}" class="btn btn-sm btn-success mr-1">
            <i class="fas fa-file-excel mr-1"></i> Unduh Template Excel (.xlsx)
        </a>
        <a href="{{ route('import-absensi.template', ['format' => 'csv']) }}" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-file-csv mr-1"></i> Unduh Template CSV (.csv)
        </a>
    @endif
@endsection

@section('content')
    @if ($kelasList->isEmpty())
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            Anda belum memiliki kelas yang ditetapkan untuk dikelola. Silakan hubungi Administrator untuk penetapan kelas.
        </div>
    @else
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-file-upload text-primary mr-2"></i> Unggah File Data Absensi (.xlsx, .xls, .csv)
                </h3>
            </div>
            <form action="{{ route('import-absensi.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    <div class="alert alert-light border text-sm mb-3">
                        <div class="font-weight-bold mb-1"><i class="fas fa-info-circle text-primary mr-1"></i> Petunjuk Format File Import:</div>
                        <ul class="mb-0 pl-3">
                            <li>Kolom wajib sesuai urutan template: <strong>NIS</strong>, <strong>Nama Siswa</strong>, <strong>Tanggal</strong> (<code>YYYY-MM-DD</code> atau <code>DD/MM/YYYY</code>), <strong>Status</strong> (<code>H</code>, <code>S</code>, <code>I</code>, <code>A</code>, atau <code>T</code>), dan <strong>Keterangan</strong>.</li>
                            <li>Ukuran file maksimal <strong>5 MB</strong> dengan ekstensi <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code>.</li>
                            <li>Data absensi pada siswa dan tanggal yang sama akan otomatis <strong>diperbarui</strong> (tidak menimbulkan data ganda).</li>
                        </ul>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="font-weight-semibold">Pilih Kelas</label>
                            <select name="kelas_id" class="form-control" required>
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}" {{ (int) ($preview['kelas_id'] ?? $selectedKelas?->id) === (int) $k->id ? 'selected' : '' }}>
                                        {{ $k->nama }} {{ $k->waliKelas ? '(' . $k->waliKelas->nama . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group col-md-7">
                            <label class="font-weight-semibold">File Spreadsheet (.xlsx / .xls / .csv — maks. 5 MB)</label>
                            <input type="file"
                                   name="file"
                                   accept=".xlsx,.xls,.csv"
                                   class="form-control-file border rounded p-1 bg-light"
                                   required>
                        </div>
                    </div>

                    @if (auth()->user()->isAdmin())
                        <div class="form-group mb-0">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox"
                                       class="custom-control-input"
                                       id="buatSiswaBaru"
                                       name="buat_siswa_baru"
                                       value="1"
                                       {{ old('buat_siswa_baru', $preview['buat_siswa_baru'] ?? false) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="buatSiswaBaru">
                                    Buat siswa baru dari file <small class="text-muted">(khusus Admin: tambahkan otomatis ke kelas terpilih jika NIS belum terdaftar)</small>
                                </label>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="card-footer bg-white text-right" style="border-bottom-left-radius:14px;border-bottom-right-radius:14px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search mr-1"></i> Tampilkan Pratinjau Import
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($preview)
        @php
            $validRows = $preview['valid_rows'] ?? [];
            $invalidRows = $preview['invalid_rows'] ?? [];
            $totalBaris = count($validRows) + count($invalidRows);
        @endphp

        <div class="row">
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body py-3">
                        <div class="text-muted text-sm">Total Baris Dibaca ({{ $preview['nama_file'] }})</div>
                        <h3 class="font-weight-bold mb-0">{{ $totalBaris }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card stat-hadir">
                    <div class="card-body py-3">
                        <div class="text-muted text-sm">Baris Valid (Siap Disimpan)</div>
                        <h3 class="font-weight-bold text-success mb-0">{{ count($validRows) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card stat-alfa">
                    <div class="card-body py-3">
                        <div class="text-muted text-sm">Baris Bermasalah (Dilewati)</div>
                        <h3 class="font-weight-bold text-danger mb-0">{{ count($invalidRows) }}</h3>
                    </div>
                </div>
            </div>
        </div>

        @if (count($invalidRows) > 0)
            <div class="card border-danger">
                <div class="card-header">
                    <h3 class="card-title text-danger">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        Daftar Baris Bermasalah ({{ count($invalidRows) }} Baris — Tidak Akan Disimpan)
                    </h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="bg-danger text-white">
                                <tr>
                                    <th style="width:70px;">Baris</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Alasan Bermasalah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invalidRows as $err)
                                    <tr>
                                        <td class="font-weight-bold">#{{ $err['baris'] }}</td>
                                        <td>{{ $err['nis'] }}</td>
                                        <td>{{ $err['nama'] }}</td>
                                        <td>{{ $err['tanggal'] }}</td>
                                        <td><code>{{ $err['status'] }}</code></td>
                                        <td class="text-danger font-weight-semibold">{{ $err['alasan'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title">
                    <i class="fas fa-check-circle text-success mr-2"></i>
                    Pratinjau Baris Valid ({{ count($validRows) }} Baris)
                </h3>
                <div class="mt-2 mt-sm-0">
                    <a href="{{ route('import-absensi.index', ['kelas_id' => $preview['kelas_id']]) }}" class="btn btn-sm btn-outline-secondary mr-1">
                        Batal
                    </a>
                    @if (count($validRows) > 0)
                        <form action="{{ route('import-absensi.commit') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="preview_token" value="{{ $preview['token'] }}">
                            <button type="submit" class="btn btn-sm btn-success font-weight-bold">
                                <i class="fas fa-save mr-1"></i> Simpan {{ count($validRows) }} Baris Valid
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-teal mb-0">
                        <thead>
                            <tr>
                                <th style="width:70px;">Baris</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($validRows as $row)
                                <tr>
                                    <td>#{{ $row['baris'] }}</td>
                                    <td>{{ $row['nis'] }}</td>
                                    <td class="font-weight-bold">{{ $row['nama'] }}</td>
                                    <td>{{ $row['kelas_nama'] }}</td>
                                    <td>{{ $row['tanggal'] }}</td>
                                    <td>
                                        @include('partials.status-badge', ['status' => $row['status_db']])
                                        @if ($row['is_terlambat'])
                                            <span class="badge badge-warning ml-1">T</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['keterangan'] !== '' ? $row['keterangan'] : '-' }}</td>
                                    <td>
                                        @if ($row['akan_buat_siswa'])
                                            <span class="badge badge-primary">Buat Siswa Baru + Simpan</span>
                                        @elseif ($row['akan_perbarui'])
                                            <span class="badge badge-warning">Perbarui Absensi</span>
                                        @else
                                            <span class="badge badge-success">Simpan Baru</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Tidak ada baris valid yang dapat disimpan. Silakan perbaiki file dan unggah kembali.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
