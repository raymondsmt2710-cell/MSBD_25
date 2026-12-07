<?php

namespace App\Models;

use App\Enums\StatusPresensiRapat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('rapat_presensi', key: 'id_presensi')]
#[Fillable(['id_rapat', 'id_siswa', 'status', 'keterangan', 'dicatat_oleh'])]
class RapatPresensi extends Model
{
    protected function casts(): array
    {
        return [
            'status' => StatusPresensiRapat::class,
        ];
    }

    public function rapat(): BelongsTo
    {
        return $this->belongsTo(Rapat::class, 'id_rapat', 'id_rapat');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id_user');
    }
}
