<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunPelajaran extends Model
{
    protected $table = 'tahun_pelajaran';

    protected $fillable = [
        'nama',
        'semester',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'tahun_pelajaran_id');
    }

    public static function aktif(): ?self
    {
        return static::where('is_aktif', true)->first();
    }

    public function labelLengkap(): string
    {
        return $this->nama . ' - Semester ' . ucfirst($this->semester);
    }
}
