<?php

namespace App\Models;

use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('rapat', key: 'id_rapat')]
#[Fillable([
    'id_kelas', 'judul', 'tanggal', 'jenis', 'status', 'notulen',
    'dibuat_oleh', 'disahkan_oleh', 'disahkan_pada',
])]
class Rapat extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis' => JenisRapat::class,
            'status' => StatusRapat::class,
            'disahkan_pada' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_rapat';
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_user');
    }

    public function pengesah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh', 'id_user');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(RapatPresensi::class, 'id_rapat', 'id_rapat');
    }
}
