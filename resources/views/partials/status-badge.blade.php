@php
    $map = [
        'hadir' => ['class' => 'badge-hadir', 'label' => 'Hadir'],
        'sakit' => ['class' => 'badge-sakit', 'label' => 'Sakit'],
        'izin'  => ['class' => 'badge-izin',  'label' => 'Izin'],
        'alfa'  => ['class' => 'badge-alfa',  'label' => 'Alfa'],
    ];
    $cfg = $map[$status ?? ''] ?? ['class' => 'badge-belum', 'label' => 'Belum Diisi'];
@endphp
<span class="badge-status {{ $cfg['class'] }}">{{ $cfg['label'] }}</span>
