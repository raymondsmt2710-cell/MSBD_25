<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\IuranKas;
use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Support\Collection;

final class Akses
{
    private const NAMA_KODE = [
        'ketua_kelas' => 'Ketua Kelas',
        'sekretaris_kelas' => 'Sekretaris',
        'bendahara_kelas' => 'Bendahara',
    ];

    public function daftarKelas(User $user): Collection
    {
        if ($user->role === Role::Admin) {
            return Kelas::query()
                ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true))
                ->orderBy('nama_kelas')
                ->get();
        }

        if ($user->role->siswaSeperti()) {
            $kelas = $this->kelasAktifSiswa($user);

            return $kelas ? collect([$kelas]) : collect();
        }

        if ($user->role === Role::Guru) {
            $guru = $user->guru;
            if (! $guru) {
                return collect();
            }

            return Kelas::query()
                ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true))
                ->where(function ($query) use ($guru) {
                    $query->where('id_wali_kelas', $guru->id_guru)
                        ->orWhereHas('jadwalPelajaran', fn ($q) => $q->where('id_guru', $guru->id_guru));
                })
                ->orderBy('nama_kelas')
                ->get();
        }

        if ($user->role === Role::OrangTua) {
            $orangTua = $user->orangTua;
            if (! $orangTua) {
                return collect();
            }

            $idSiswa = $orangTua->siswa()->pluck('siswa.id_siswa');

            return Kelas::query()
                ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true))
                ->whereHas('anggotaKelas', fn ($q) => $q->whereIn('id_siswa', $idSiswa))
                ->orderBy('nama_kelas')
                ->get();
        }

        return collect();
    }

    /**
     * Kelas yang boleh dilihat pada modul keuangan.
     *
     * Guru dibatasi hanya pada kelas yang ia walikan, sedangkan peran lain
     * memakai aturan kelas umum (daftarKelas). Pemisahan ini sengaja dibuat
     * agar pembatasan kas tidak ikut menutup modul lain seperti denah.
     */
    public function daftarKelasKas(User $user): Collection
    {
        if ($user->role === Role::Guru) {
            return $this->kelasWali($user);
        }

        return $this->daftarKelas($user);
    }

    public function kelasWali(User $user): Collection
    {
        $guru = $user->guru;
        if (! $guru) {
            return collect();
        }

        return Kelas::query()
            ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true))
            ->where('id_wali_kelas', $guru->id_guru)
            ->orderBy('nama_kelas')
            ->get();
    }

    public function bisaLihatKas(User $user, Kelas $kelas): bool
    {
        if ($user->role === Role::Guru) {
            return $this->waliKelasDari($user, $kelas);
        }

        return $this->bisaLihatKelas($user, $kelas);
    }

    /**
     * Apakah pengguna berhak melihat menu keuangan sama sekali.
     * Guru yang bukan wali kelas manapun tidak mendapat menu ini.
     */
    public function punyaKas(User $user): bool
    {
        return $this->daftarKelasKas($user)->isNotEmpty();
    }

    public function kelasAktifSiswa(User $user): ?Kelas
    {
        $siswa = $user->siswa;
        if (! $siswa) {
            return null;
        }

        return Kelas::query()
            ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', true))
            ->whereHas('anggotaKelas', fn ($q) => $q->where('id_siswa', $siswa->id_siswa))
            ->first();
    }

    public function kelasTerpilih(User $user, ?int $idKelas = null): ?Kelas
    {
        $daftar = $this->daftarKelas($user);

        if ($idKelas) {
            $dipilih = $daftar->firstWhere('id_kelas', $idKelas);
            if ($dipilih) {
                return $dipilih;
            }
        }

        return $daftar->first();
    }

    /**
     * Versi kelasTerpilih untuk modul keuangan (memakai aturan daftarKelasKas).
     */
    public function kelasTerpilihKas(User $user, ?int $idKelas = null): ?Kelas
    {
        $daftar = $this->daftarKelasKas($user);

        if ($idKelas) {
            $dipilih = $daftar->firstWhere('id_kelas', $idKelas);
            if ($dipilih) {
                return $dipilih;
            }
        }

        return $daftar->first();
    }

    public function siswaTerlihat(User $user, Kelas $kelas): ?Collection
    {

        if (
            $user->role === Role::BendaharaKas
            || $this->isBendahara($user, $kelas)
            || $this->isKetuaKelas($user, $kelas)
        ) {
            return null;
        }

        if ($user->role->siswaSeperti()) {
            $siswa = $user->siswa;

            return $siswa ? collect([$siswa->id_siswa]) : collect();
        }

        if ($user->role === Role::OrangTua) {
            $orangTua = $user->orangTua;
            if (! $orangTua) {
                return collect();
            }

            return $orangTua->siswa()
                ->whereHas('anggotaKelas', fn ($q) => $q->where('id_kelas', $kelas->id_kelas))
                ->pluck('siswa.id_siswa');
        }

        return null;
    }

    public function bisaLaporIuran(User $user, IuranKas $iuran): bool
    {
        if ($user->role !== Role::OrangTua) {
            return false;
        }

        $orangTua = $user->orangTua;
        if (! $orangTua) {
            return false;
        }

        return $orangTua->siswa()
            ->where('siswa.id_siswa', $iuran->id_siswa)
            ->whereHas('anggotaKelas', fn ($q) => $q->where('id_kelas', $iuran->id_kelas))
            ->exists();
    }

    public function namaJabatan(User $user, Kelas $kelas): Collection
    {
        $siswa = $user->siswa;
        if (! $siswa) {
            return collect();
        }

        return Jabatan::query()
            ->whereHas('pengurusKelas', fn ($q) => $q
                ->where('id_kelas', $kelas->id_kelas)
                ->where('id_siswa', $siswa->id_siswa))
            ->pluck('nama_jabatan');
    }

    public function isBendahara(User $user, ?Kelas $kelas = null): bool
    {
        return $this->punyaIzin($user, 'bendahara_kelas', $kelas);
    }

    public function isKetuaKelas(User $user, ?Kelas $kelas = null): bool
    {
        return $this->punyaIzin($user, 'ketua_kelas', $kelas);
    }

    public function isSekretarisKelas(User $user, ?Kelas $kelas = null): bool
    {
        return $this->punyaIzin($user, 'sekretaris_kelas', $kelas);
    }

    public function kodeIzin(User $user, ?Kelas $kelas = null): Collection
    {
        $kelas ??= $this->kelasAktifSiswa($user);
        if (! $kelas) {
            return collect();
        }

        $siswa = $user->siswa;
        if (! $siswa) {
            return collect();
        }

        return Jabatan::query()
            ->where('lingkup', 'kelas')
            ->whereHas('pengurusKelas', fn ($q) => $q
                ->where('id_kelas', $kelas->id_kelas)
                ->where('id_siswa', $siswa->id_siswa))
            ->whereNotNull('kode')
            ->pluck('kode');
    }

    public function punyaIzin(User $user, string $kode, ?Kelas $kelas = null): bool
    {
        $kelas ??= $this->kelasAktifSiswa($user);
        if (! $kelas) {
            return false;
        }

        $siswa = $user->siswa;
        if (! $siswa) {
            return false;
        }

        $nama = self::NAMA_KODE[$kode] ?? null;

        return Jabatan::query()
            ->where('lingkup', 'kelas')
            ->whereHas('pengurusKelas', fn ($q) => $q
                ->where('id_kelas', $kelas->id_kelas)
                ->where('id_siswa', $siswa->id_siswa))
            ->get(['kode', 'nama_jabatan'])
            ->contains(fn (Jabatan $jabatan) => filled($jabatan->kode)
                ? $jabatan->kode === $kode
                : $nama !== null && strcasecmp((string) $jabatan->nama_jabatan, $nama) === 0);
    }

    public function waliKelasDari(User $user, Kelas $kelas): bool
    {
        $guru = $user->guru;

        return $guru !== null && (int) $kelas->id_wali_kelas === (int) $guru->id_guru;
    }


    public function bisaLihatKelas(User $user, Kelas $kelas): bool
    {
        return $this->daftarKelas($user)->contains('id_kelas', $kelas->id_kelas);
    }

    public function bisaKelolaKas(User $user, Kelas $kelas): bool
    {

        if ($user->role === Role::BendaharaKas) {
            return $this->bisaLihatKelas($user, $kelas);
        }

        return $user->role === Role::Admin || $this->isBendahara($user, $kelas);
    }

    public function bisaKelolaKursi(User $user, Kelas $kelas): bool
    {
        return $user->role === Role::Admin;
    }

    public function bisaKelolaRuangan(User $user): bool
    {
        return $user->role === Role::Admin;
    }
}
