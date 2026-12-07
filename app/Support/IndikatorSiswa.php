<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\KasService;

/**
 * Indikator tugas pada beranda siswa (spec wewenang jabatan §5.8).
 *
 * Saat ini hanya kas kelas yang ditampilkan, karena artefak itulah yang
 * dimiliki jabatan bendahara. Indikator hanya diisi bila pengguna memang
 * memegang wewenangnya, sehingga siswa biasa tidak menerima data yang
 * bukan haknya.
 */
final class IndikatorSiswa
{
    public function __construct(private readonly Akses $akses) {}

    /**
     * @return array{kas: ?array}
     */
    public function untuk(User $user): array
    {
        $kelas = $this->akses->kelasAktifSiswa($user);
        if (! $kelas) {
            return ['kas' => null];
        }

        return [
            'kas' => $this->akses->bisaKelolaKas($user, $kelas) ? $this->kas($kelas) : null,
        ];
    }

    /**
     * @return array{kelas: string, saldo: float, terakhir: ?string}
     */
    private function kas(Kelas $kelas): array
    {
        $ringkasan = app(KasService::class)->ringkasan($kelas);

        $terakhir = TransaksiKas::query()
            ->where('id_kelas', $kelas->id_kelas)
            ->aktif()
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->first();

        return [
            'kelas' => $kelas->nama_kelas,
            'saldo' => $ringkasan['saldo'],
            'terakhir' => $terakhir?->tanggal?->format('d M Y'),
        ];
    }
}
