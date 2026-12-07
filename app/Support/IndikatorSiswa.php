<?php

namespace App\Support;

use App\Enums\StatusRapat;
use App\Models\Kelas;
use App\Models\Rapat;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\KasService;

/**
 * Tiga indikator setara di beranda siswa (spec wewenang jabatan §5.8): kas
 * terakhir, rapat terakhir, dan notulen terakhir. Tujuannya agar artefak
 * sekretaris (notulen) dan bendahara (kas) sama-sama terlihat, bukan hanya kas.
 *
 * Setiap indikator hanya diisi bila pengguna memang memegang wewenangnya,
 * sehingga siswa biasa tidak menerima data yang bukan haknya.
 */
final class IndikatorSiswa
{
    public function __construct(private readonly Akses $akses) {}

    /**
     * @return array{kas: ?array, rapat: ?array, notulen: ?array}
     */
    public function untuk(User $user): array
    {
        $kelas = $this->akses->kelasAktifSiswa($user);
        if (! $kelas) {
            return ['kas' => null, 'rapat' => null, 'notulen' => null];
        }

        return [
            'kas' => $this->akses->bisaKelolaKas($user, $kelas) ? $this->kas($kelas) : null,
            'rapat' => $this->akses->bisaKelolaRapat($user, $kelas) ? $this->rapat($kelas) : null,
            'notulen' => $this->akses->bisaIsiNotulen($user, $kelas) ? $this->notulen($kelas) : null,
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

    /**
     * @return ?array{judul: string, tanggal: string, status: string}
     */
    private function rapat(Kelas $kelas): ?array
    {
        $rapat = Rapat::query()
            ->where('id_kelas', $kelas->id_kelas)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_rapat')
            ->first();

        if (! $rapat) {
            return null;
        }

        return [
            'judul' => $rapat->judul,
            'tanggal' => $rapat->tanggal?->format('d M Y') ?? '—',
            'status' => $rapat->status?->label() ?? '—',
            'warna' => $rapat->status?->warna() ?? 'gray',
        ];
    }

    /**
     * Notulen hanya dihitung setelah rapat disahkan, karena draf notulen masih
     * dapat berubah dan belum menjadi artefak resmi.
     *
     * @return ?array{judul: string, disahkan: string}
     */
    private function notulen(Kelas $kelas): ?array
    {
        $rapat = Rapat::query()
            ->where('id_kelas', $kelas->id_kelas)
            ->whereNotNull('notulen')
            ->where('notulen', '!=', '')
            ->where('status', StatusRapat::Disahkan)
            ->orderByDesc('disahkan_pada')
            ->orderByDesc('tanggal')
            ->orderByDesc('id_rapat')
            ->first();

        if (! $rapat) {
            return null;
        }

        return [
            'judul' => $rapat->judul,
            'disahkan' => $rapat->disahkan_pada?->format('d M Y') ?? 'Belum disahkan',
        ];
    }
}
