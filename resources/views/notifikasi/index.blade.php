@extends('layouts.app')

@section('title', 'Notifikasi Absensi')
@section('page_title', 'Notifikasi Informasi & Pengingat Absensi')

@section('page_actions')
    <form action="{{ route('notifikasi.pengingat') }}" method="POST" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-warning btn-sm mr-1">
            <i class="fas fa-bell mr-1"></i> Kirim Pengingat Hari Ini
        </button>
    </form>
    @if (auth()->user()->unreadNotifications()->count() > 0)
        <form action="{{ route('notifikasi.baca-semua') }}" method="POST" class="d-inline">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-check-double mr-1"></i> Tandai Semua Dibaca
            </button>
        </form>
    @endif
@endsection

@section('content')
    <!-- Status Pengisian Absensi Hari Ini -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-clock text-primary mr-2"></i>
                Status Pengisian Absensi Hari Ini ({{ $hariIni->translatedFormat('l, d F Y') }})
            </h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-teal mb-0">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Wali Kelas</th>
                            <th>Sekretaris Kelas</th>
                            <th class="text-center">Tercatat</th>
                            <th class="text-center">Status Hari Ini</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($statusKelasHariIni as $item)
                            <tr>
                                <td class="font-weight-bold">{{ $item['kelas']->nama }}</td>
                                <td>{{ $item['kelas']->waliKelas?->nama ?? '-' }}</td>
                                <td>{{ $item['kelas']->sekretaris?->nama ?? '-' }}</td>
                                <td class="text-center">{{ $item['tercatat'] }} / {{ $item['kelas']->siswa_count }}</td>
                                <td class="text-center">
                                    @if ($liburHariIni)
                                        <span class="badge badge-info">Hari Libur ({{ $liburHariIni->keterangan }})</span>
                                    @elseif ($item['lengkap'])
                                        <span class="badge-status badge-hadir">Sudah Lengkap</span>
                                    @else
                                        <span class="badge-status badge-sakit">Belum Lengkap</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('absensi.index', ['kelas_id' => $item['kelas']->id]) }}" class="btn btn-xs btn-primary">
                                        Kelola Absensi
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Belum ada kelas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Daftar Notifikasi Terkini -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-bell text-primary mr-2"></i> Daftar Notifikasi Terkini</h3>
        </div>
        <div class="card-body p-0">
            <ul class="list-group list-group-flush">
                @forelse ($notifikasiList as $notif)
                    <li class="list-group-item d-flex justify-content-between align-items-start {{ is_null($notif->read_at) ? 'bg-light' : '' }}">
                        <div class="pr-3">
                            <div class="font-weight-bold">
                                @if (is_null($notif->read_at))
                                    <span class="badge badge-primary mr-1">Baru</span>
                                @endif
                                {{ $notif->data['judul'] ?? 'Informasi Absensi' }}
                            </div>
                            <div class="text-sm text-dark mt-1">{{ $notif->data['pesan'] ?? '' }}</div>
                            <small class="text-muted">
                                <i class="far fa-clock mr-1"></i> {{ $notif->created_at->diffForHumans() }}
                            </small>
                        </div>
                        <div class="text-nowrap">
                            @if (! empty($notif->data['url']))
                                <form action="{{ route('notifikasi.baca', $notif->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="buka" value="1">
                                    <button type="submit" class="btn btn-xs btn-outline-primary mr-1">Buka</button>
                                </form>
                            @endif
                            @if (is_null($notif->read_at))
                                <form action="{{ route('notifikasi.baca', $notif->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs btn-outline-secondary">Tandai Dibaca</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted py-4">
                        Belum ada notifikasi absensi.
                    </li>
                @endforelse
            </ul>
        </div>
        @if ($notifikasiList->hasPages())
            <div class="card-footer bg-white">
                {{ $notifikasiList->links() }}
            </div>
        @endif
    </div>
@endsection
