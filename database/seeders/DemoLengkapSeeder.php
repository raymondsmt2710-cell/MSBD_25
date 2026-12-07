<?php

namespace Database\Seeders;

use App\Enums\JenisKas;
use App\Enums\KategoriKas;
use App\Enums\Role;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoLengkapSeeder extends Seeder
{
    private string $hash;

    private Carbon $now;

    private int $idAdmin = 0;

    private int $idBendahara = 0;

    private array $guru = [];

    private array $siswa = [];

    private array $kelas = [];

    private array $anggota = [];

    private array $jadwal = [];

    public function run(): void
    {
        $this->call(JabatanSeeder::class);

        $this->hash = Hash::make('password');
        $this->now = now();

        DB::transaction(function (): void {
            $tahun = $this->tahunAktif();
            $tahunLalu = $this->tahunLalu();

            $this->bersihkanDataDemo($tahun);

            $this->idAdmin = $this->user('admin', Role::Admin);
            $this->user('raymond', Role::Admin);

            $this->guru = $this->buatGuru();
            $mapel = $this->buatMapel();
            $this->kelas = $this->buatKelas($tahun);
            $this->siswa = $this->buatSiswa();
            $this->buatAnggotaKelas();
            $this->buatOrangTua();
            $this->buatRuangan();
            $this->jadwal = $this->buatJadwal($mapel);
            $this->buatPengurusKelas();
            $this->buatPengurusOrganisasi($tahun);
            $this->buatDenah();
            $this->buatPresensi();
            $this->buatKas();
            $this->buatPemilihan($tahun, $tahunLalu);
        });
    }

    private function user(string $username, Role|string $role): int
    {
        $nilaiRole = $role instanceof Role ? $role->value : $role;

        DB::table('users')->updateOrInsert(
            ['username' => $username],
            [
                'password_hash' => $this->hash,
                'role' => $nilaiRole,
                'is_active' => true,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ],
        );

        return (int) DB::table('users')->where('username', $username)->value('id_user');
    }

    private function tahunAktif(): int
    {
        DB::table('tahun_ajaran')->updateOrInsert(
            ['nama' => '2026/2027'],
            [
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2027-06-30',
                'is_aktif' => true,
            ],
        );

        $id = (int) DB::table('tahun_ajaran')->where('nama', '2026/2027')->value('id_tahun_ajaran');

        DB::table('tahun_ajaran')
            ->where('id_tahun_ajaran', '!=', $id)
            ->update(['is_aktif' => false]);

        return $id;
    }

    private function tahunLalu(): int
    {
        DB::table('tahun_ajaran')->updateOrInsert(
            ['nama' => '2025/2026'],
            [
                'tanggal_mulai' => '2025-07-01',
                'tanggal_selesai' => '2026-06-30',
                'is_aktif' => false,
            ],
        );

        return (int) DB::table('tahun_ajaran')->where('nama', '2025/2026')->value('id_tahun_ajaran');
    }

    private function bersihkanDataDemo(int $tahun): void
    {
        $idKelas = DB::table('kelas')->where('id_tahun_ajaran', $tahun)->pluck('id_kelas');
        $idJadwal = DB::table('jadwal_pelajaran')->whereIn('id_kelas', $idKelas)->pluck('id_jadwal');

        if ($idKelas->isNotEmpty()) {
            DB::table('iuran_kas')->whereIn('id_kelas', $idKelas)->delete();
            DB::table('transaksi_kas')->whereIn('id_kelas', $idKelas)->delete();
            DB::table('denah_kelas')->whereIn('id_kelas', $idKelas)->delete();
            DB::table('pengurus_kelas')->whereIn('id_kelas', $idKelas)->delete();
        }

        if ($idJadwal->isNotEmpty()) {
            DB::table('sesi_presensi')->whereIn('id_jadwal', $idJadwal)->delete();
        }

        if ($idKelas->isNotEmpty()) {
            DB::table('anggota_kelas')->whereIn('id_kelas', $idKelas)->delete();
            DB::table('jadwal_pelajaran')->whereIn('id_kelas', $idKelas)->delete();
        }

        DB::table('pengajuan_izin')->delete();
        DB::table('log_presensi')->delete();
        DB::table('orang_tua_siswa')->delete();
        DB::table('pengurus_organisasi')->delete();
    }

    private function buatGuru(): array
    {
        $data = [
            ['guru1', '198001012005011001', 'Budi Santoso, S.Pd.', 'L', '081234567890', 'guru1@sekolah.test'],
            ['guru2', '198001012005011002', 'Siti Aminah, S.Pd.', 'P', '081234567891', 'guru2@sekolah.test'],
            ['guru3', '198001012005011003', 'Andi Pratama, S.Pd.', 'L', '081234567892', 'guru3@sekolah.test'],
            ['guru4', '198001012005011004', 'Dewi Kartika, S.Pd.', 'P', '081234567893', 'guru4@sekolah.test'],
        ];

        $hasil = [];

        foreach ($data as $index => [$username, $nip, $nama, $jk, $hp, $email]) {
            $idUser = $this->user($username, Role::Guru);

            DB::table('guru')->updateOrInsert(
                ['id_user' => $idUser],
                [
                    'nip' => $nip,
                    'nama_guru' => $nama,
                    'jenis_kelamin' => $jk,
                    'no_hp' => $hp,
                    'email' => $email,
                ],
            );

            $hasil[$index] = (int) DB::table('guru')->where('id_user', $idUser)->value('id_guru');
        }

        return $hasil;
    }

    private function buatMapel(): array
    {
        $data = [
            'MTK' => 'Matematika',
            'BIN' => 'Bahasa Indonesia',
            'BIG' => 'Bahasa Inggris',
            'IPA' => 'Ilmu Pengetahuan Alam',
            'IPS' => 'Ilmu Pengetahuan Sosial',
            'PKN' => 'Pendidikan Pancasila dan Kewarganegaraan',
            'PJOK' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
            'SENI' => 'Seni Budaya',
            'PRA' => 'Prakarya',
            'KIM' => 'Kimia',
            'DEMO' => 'Demontrasi Presensi',
        ];

        $hasil = [];

        foreach ($data as $kode => $nama) {
            DB::table('mata_pelajaran')->updateOrInsert(
                ['kode_mapel' => $kode],
                ['nama_mapel' => $nama],
            );

            $hasil[$kode] = (int) DB::table('mata_pelajaran')->where('kode_mapel', $kode)->value('id_mapel');
        }

        return $hasil;
    }

    private function buatKelas(int $tahun): array
    {
        $data = [
            'XI IPA 1' => ['tingkat' => 11, 'ruangan' => 'R-101', 'wali' => 0],
            'XI IPA 2' => ['tingkat' => 11, 'ruangan' => 'R-102', 'wali' => 1],
            'X IPA 1' => ['tingkat' => 10, 'ruangan' => 'R-103', 'wali' => 2],
            'XII IPA 1' => ['tingkat' => 12, 'ruangan' => 'R-301', 'wali' => 3],
        ];

        $hasil = [];

        foreach ($data as $nama => $info) {
            DB::table('kelas')->updateOrInsert(
                ['id_tahun_ajaran' => $tahun, 'nama_kelas' => $nama],
                [
                    'tingkat' => $info['tingkat'],
                    'jurusan' => 'IPA',
                    'id_wali_kelas' => $this->guru[$info['wali']],
                    'ruangan' => $info['ruangan'],
                ],
            );

            $hasil[$nama] = (int) DB::table('kelas')
                ->where('id_tahun_ajaran', $tahun)
                ->where('nama_kelas', $nama)
                ->value('id_kelas');
        }

        return $hasil;
    }

    private function buatSiswa(): array
    {
        $namaSiswa = [
            1 => 'Ahmad Fauzi',
            2 => 'Siti Nurhaliza',
            3 => 'Budi Santoso',
            4 => 'Dewi Lestari',
            5 => 'Rizky Pratama',
            6 => 'Ayu Wulandari',
            7 => 'Fajar Nugroho',
            8 => 'Nadia Putri',
            9 => 'Ivan Karo',
            10 => 'Aditya Pratama',
            11 => 'Bunga Lestari',
            12 => 'Chandra Sitepu',
            13 => 'Dimas Simanjuntak',
            14 => 'Eka Ginting',
            15 => 'Fitri Sembiring',
            16 => 'Gilang Tarigan',
            17 => 'Hana Sinaga',
            18 => 'Intan Sitorus',
            19 => 'Joko Purba',
            20 => 'Kartika Sari',
            21 => 'Lukman Hakim',
            22 => 'Maya Anggraini',
            23 => 'Nanda Sipayung',
        ];

        $hasil = [];

        foreach ($namaSiswa as $no => $nama) {
            $idUser = $this->user('siswa'.$no, Role::Siswa);

            DB::table('siswa')->updateOrInsert(
                ['id_user' => $idUser],
                [
                    'nis' => '2026'.str_pad((string) $no, 3, '0', STR_PAD_LEFT),
                    'nisn' => '0061235'.str_pad((string) $no, 3, '0', STR_PAD_LEFT),
                    'nama_siswa' => $nama,
                    'jenis_kelamin' => $no % 2 === 1 ? 'L' : 'P',
                    'tempat_lahir' => 'Kabanjahe',
                    'tanggal_lahir' => '2009-'.str_pad((string) (($no - 1) % 12 + 1), 2, '0', STR_PAD_LEFT).'-'.str_pad((string) (($no - 1) % 28 + 1), 2, '0', STR_PAD_LEFT),
                    'alamat' => 'Jl. Pendidikan No. '.$no.', Kabanjahe',
                    'no_hp' => '08120000'.str_pad((string) $no, 4, '0', STR_PAD_LEFT),
                    'status' => 'aktif',
                ],
            );

            $hasil[$no] = (int) DB::table('siswa')->where('id_user', $idUser)->value('id_siswa');
        }

        $idUserBendahara = $this->user('bendahara', Role::BendaharaKas);

        DB::table('siswa')->updateOrInsert(
            ['id_user' => $idUserBendahara],
            [
                'nis' => '2026099',
                'nisn' => '0061234099',
                'nama_siswa' => 'Bendahara Kas (Demo)',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Kabanjahe',
                'tanggal_lahir' => '2009-01-15',
                'alamat' => 'Jl. Pendidikan No. 99, Kabanjahe',
                'no_hp' => '08120000099',
                'status' => 'aktif',
            ],
        );

        $hasil['bendahara'] = (int) DB::table('siswa')->where('id_user', $idUserBendahara)->value('id_siswa');
        $this->idBendahara = $idUserBendahara;

        return $hasil;
    }

    private function buatAnggotaKelas(): void
    {
        $peta = [
            'XI IPA 1' => [1, 2, 3, 4, 5, 6],
            'XI IPA 2' => [7, 8, 9, 10, 11, 'bendahara'],
            'X IPA 1' => [13, 14, 15, 16, 17, 18],
            'XII IPA 1' => [12, 19, 20, 21, 22, 23],
        ];

        foreach ($peta as $namaKelas => $daftar) {
            $this->anggota[$namaKelas] = [];

            foreach ($daftar as $index => $kunci) {
                $idSiswa = $this->siswa[$kunci];
                $this->anggota[$namaKelas][] = $idSiswa;

                DB::table('anggota_kelas')->insert([
                    'id_kelas' => $this->kelas[$namaKelas],
                    'id_siswa' => $idSiswa,
                    'no_absen' => $index + 1,
                ]);
            }
        }
    }

    private function buatOrangTua(): void
    {
        $data = [
            ['ortu1', 'Bapak Ahmad', '081298765432', 'ortu1@sekolah.test', 'Karyawan', 'Jl. Pendidikan No. 1, Kabanjahe', [
                1 => ['ayah', true],
                7 => ['ayah', false],
            ]],
            ['ortu2', 'Ibu Siti', '081298765433', 'ortu2@sekolah.test', 'Guru', 'Jl. Pendidikan No. 13, Kabanjahe', [
                13 => ['ibu', true],
                14 => ['ibu', false],
            ]],
            ['ortu3', 'Bapak Joko', '081298765434', 'ortu3@sekolah.test', 'Petani', 'Jl. Pendidikan No. 19, Kabanjahe', [
                19 => ['wali', true],
            ]],
        ];

        foreach ($data as [$username, $nama, $hp, $email, $pekerjaan, $alamat, $anak]) {
            $idUser = $this->user($username, Role::OrangTua);

            DB::table('orang_tua')->updateOrInsert(
                ['id_user' => $idUser],
                [
                    'nama' => $nama,
                    'no_hp' => $hp,
                    'email' => $email,
                    'pekerjaan' => $pekerjaan,
                    'alamat' => $alamat,
                ],
            );

            $idOrangTua = (int) DB::table('orang_tua')->where('id_user', $idUser)->value('id_orang_tua');

            foreach ($anak as $noSiswa => [$hubungan, $utama]) {
                DB::table('orang_tua_siswa')->insert([
                    'id_orang_tua' => $idOrangTua,
                    'id_siswa' => $this->siswa[$noSiswa],
                    'hubungan' => $hubungan,
                    'is_kontak_utama' => $utama,
                ]);
            }
        }
    }

    private function buatRuangan(): void
    {
        $data = [
            ['R-101', 'Ruang Kelas XI IPA 1', 'kelas', 'Gedung Utama', 1, 32, ['AC', 'Proyektor', 'Papan Tulis'], 1, 1, 6, 4, 'tersedia'],
            ['R-102', 'Ruang Kelas XI IPA 2', 'kelas', 'Gedung Utama', 1, 32, ['AC', 'Proyektor', 'Papan Tulis'], 8, 1, 6, 4, 'tersedia'],
            ['R-103', 'Ruang Kelas X IPA 1', 'kelas', 'Gedung Utama', 1, 32, ['AC', 'Proyektor', 'Papan Tulis'], 15, 1, 6, 4, 'tersedia'],
            ['R-201', 'Ruang Kelas Cadangan', 'kelas', 'Gedung Utama', 2, 32, ['AC', 'Proyektor', 'Papan Tulis'], 22, 1, 6, 4, 'tersedia'],
            ['R-301', 'Ruang Kelas XII IPA 1', 'kelas', 'Gedung Utama', 3, 32, ['AC', 'Proyektor', 'Papan Tulis'], 29, 1, 6, 4, 'tersedia'],
            ['LAB-KOM', 'Laboratorium Komputer', 'laboratorium', 'Gedung Utama', 2, 36, ['40 PC', 'AC', 'Proyektor'], 1, 6, 7, 4, 'tersedia'],
            ['LAB-IPA', 'Laboratorium IPA', 'laboratorium', 'Gedung Utama', 2, 30, ['Mikroskop', 'Alat Peraga', 'AC'], 9, 6, 7, 4, 'tersedia'],
            ['PERPUS', 'Perpustakaan', 'perpustakaan', 'Gedung Utama', 2, 60, ['Rak Buku', 'Meja Baca', 'AC', 'WiFi'], 17, 6, 8, 4, 'tersedia'],
            ['RG', 'Ruang Guru', 'ruang_guru', 'Gedung Utama', 1, 25, ['Meja Kerja', 'AC', 'Sofa'], 26, 6, 6, 4, 'tersedia'],
            ['AULA', 'Aula Serbaguna', 'lainnya', 'Gedung Pendukung', 1, 200, ['Panggung', 'Sound System', 'AC'], 1, 11, 16, 8, 'tersedia'],
            ['KANTIN', 'Kantin Sekolah', 'kantin', 'Gedung Pendukung', 1, 80, ['Meja Makan', 'Kios', 'Tempat Cuci Tangan'], 18, 11, 10, 5, 'tersedia'],
            ['UKS', 'Unit Kesehatan Sekolah', 'uks', 'Gedung Pendukung', 1, 10, ['Tempat Tidur', 'Obat-obatan', 'Kursi Roda'], 29, 11, 5, 4, 'tersedia'],
            ['RUANG-BK', 'Ruang Bimbingan dan Konseling', 'ruang_guru', 'Gedung Pendukung', 1, 12, ['Meja Konseling', 'AC', 'Sofa'], 1, 20, 6, 4, 'tersedia'],
            ['KOPERASI', 'Koperasi Siswa', 'lainnya', 'Gedung Pendukung', 1, 20, ['Etalase', 'Meja Kasir'], 8, 20, 6, 4, 'tutup'],
            ['TOILET', 'Toilet Bersama', 'toilet', 'Gedung Pendukung', 1, 20, ['Air Bersih', 'Sabun'], 15, 20, 4, 4, 'maintenance'],
        ];

        foreach ($data as [$kode, $nama, $kategori, $gedung, $lantai, $kapasitas, $fasilitas, $x, $y, $lebar, $tinggi, $status]) {
            DB::table('ruangan_sekolah')->updateOrInsert(
                ['kode_ruangan' => $kode],
                [
                    'nama_ruangan' => $nama,
                    'kategori' => $kategori,
                    'gedung' => $gedung,
                    'lantai' => $lantai,
                    'kapasitas' => $kapasitas,
                    'fasilitas' => json_encode($fasilitas),
                    'deskripsi' => $nama.' untuk kegiatan belajar dan fasilitas sekolah.',
                    'posisi_x' => $x,
                    'posisi_y' => $y,
                    'lebar_grid' => $lebar,
                    'tinggi_grid' => $tinggi,
                    'status' => $status,
                    'jam_buka' => '07:00',
                    'jam_tutup' => '15:00',
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ],
            );
        }
    }

    private function buatJadwal(array $mapel): array
    {
        $hari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];
        $slot = [
            ['07:00:00', '08:30:00'],
            ['09:00:00', '10:30:00'],
        ];
        $kodeMapel = ['MTK', 'BIN', 'BIG', 'IPA', 'IPS', 'PKN', 'PJOK', 'SENI', 'PRA', 'KIM'];
        $hasil = [];
        $indexKelas = 0;

        foreach ($this->kelas as $namaKelas => $idKelas) {
            foreach ($hari as $indexHari => $namaHari) {
                foreach ($slot as $indexSlot => [$mulai, $selesai]) {
                    $indexGuru = ($indexKelas + $indexHari + $indexSlot) % 4;
                    $kode = $kodeMapel[($indexKelas * 2 + $indexHari * 2 + $indexSlot) % count($kodeMapel)];

                    $idJadwal = DB::table('jadwal_pelajaran')->insertGetId([
                        'id_kelas' => $idKelas,
                        'id_mapel' => $mapel[$kode],
                        'id_guru' => $this->guru[$indexGuru],
                        'semester' => 'ganjil',
                        'hari' => $namaHari,
                        'jam_mulai' => $mulai,
                        'jam_selesai' => $selesai,
                    ]);

                    $hasil[] = [
                        'id_jadwal' => $idJadwal,
                        'id_kelas' => $idKelas,
                        'id_guru' => $this->guru[$indexGuru],
                        'nama_kelas' => $namaKelas,
                        'hari' => $namaHari,
                        'jam_mulai' => $mulai,
                        'jam_selesai' => $selesai,
                        'demo' => false,
                    ];
                }
            }

            $indexKelas++;
        }

        $petaHari = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu'];
        $hariDemo = $petaHari[$this->now->dayOfWeekIso] ?? 'senin';
        $namaKelasDemo = 'XI IPA 1';

        $idJadwalDemo = DB::table('jadwal_pelajaran')->insertGetId([
            'id_kelas' => $this->kelas[$namaKelasDemo],
            'id_mapel' => $mapel['DEMO'],
            'id_guru' => $this->guru[0],
            'semester' => 'ganjil',
            'hari' => $hariDemo,
            'jam_mulai' => '00:00:00',
            'jam_selesai' => '23:59:59',
        ]);

        $hasil[] = [
            'id_jadwal' => $idJadwalDemo,
            'id_kelas' => $this->kelas[$namaKelasDemo],
            'id_guru' => $this->guru[0],
            'nama_kelas' => $namaKelasDemo,
            'hari' => $hariDemo,
            'jam_mulai' => '00:00:00',
            'jam_selesai' => '23:59:59',
            'demo' => true,
        ];

        return $hasil;
    }

    private function buatPengurusKelas(): void
    {
        $namaJabatan = [
            'Ketua Kelas',
            'Wakil Ketua Kelas',
            'Sekretaris',
            'Bendahara',
            'Seksi Kebersihan',
            'Seksi Keamanan',
        ];

        $idJabatan = [];

        foreach ($namaJabatan as $nama) {
            $idJabatan[$nama] = (int) DB::table('jabatan')
                ->where('nama_jabatan', $nama)
                ->where('lingkup', 'kelas')
                ->value('id_jabatan');
        }

        foreach ($this->kelas as $namaKelas => $idKelas) {
            foreach ($this->anggota[$namaKelas] as $index => $idSiswa) {
                DB::table('pengurus_kelas')->insert([
                    'id_kelas' => $idKelas,
                    'id_siswa' => $idSiswa,
                    'id_jabatan' => $idJabatan[$namaJabatan[$index]],
                ]);
            }
        }
    }

    private function buatPengurusOrganisasi(int $tahun): void
    {
        $idOsis = $this->organisasi(
            'OSIS',
            'OSIS',
            'Organisasi Siswa Intra Sekolah SMA Negeri 1 Kabanjahe.',
            $this->guru[0],
        );

        $idMpk = $this->organisasi(
            'MPK',
            'MPK',
            'Majelis Perwakilan Kelas SMA Negeri 1 Kabanjahe.',
            $this->guru[1],
        );

        $jabatan = [];

        foreach (['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara'] as $nama) {
            $jabatan[$nama] = (int) DB::table('jabatan')
                ->where('nama_jabatan', $nama)
                ->where('lingkup', 'organisasi')
                ->value('id_jabatan');
        }

        $jabatanKoordinator = (int) DB::table('jabatan')
            ->where('nama_jabatan', 'Koordinator Bidang')
            ->where('lingkup', 'organisasi')
            ->value('id_jabatan');

        $bidang = ['Kegiatan', 'Prestasi', 'Sosial', 'Keagamaan', 'Olahraga'];

        $this->isiPengurusOrganisasi($idOsis, $tahun, [1, 2, 3, 4, 5, 6, 7, 8, 9], $jabatan, $jabatanKoordinator, $bidang);
        $this->isiPengurusOrganisasi($idMpk, $tahun, [10, 11, 12, 13, 14, 15, 16, 17, 18], $jabatan, $jabatanKoordinator, $bidang);
    }

    private function organisasi(string $nama, string $singkatan, string $deskripsi, int $pembina): int
    {
        DB::table('organisasi')->updateOrInsert(
            ['nama_organisasi' => $nama],
            [
                'singkatan' => $singkatan,
                'deskripsi' => $deskripsi,
                'id_pembina' => $pembina,
            ],
        );

        return (int) DB::table('organisasi')->where('nama_organisasi', $nama)->value('id_organisasi');
    }

    private function isiPengurusOrganisasi(
        int $idOrganisasi,
        int $tahun,
        array $nomorSiswa,
        array $jabatan,
        int $jabatanKoordinator,
        array $bidang,
    ): void {
        $urutanJabatan = ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara'];

        foreach ($urutanJabatan as $index => $nama) {
            DB::table('pengurus_organisasi')->insert([
                'id_organisasi' => $idOrganisasi,
                'id_tahun_ajaran' => $tahun,
                'id_siswa' => $this->siswa[$nomorSiswa[$index]],
                'id_jabatan' => $jabatan[$nama],
                'bidang' => null,
            ]);
        }

        foreach ($bidang as $index => $namaBidang) {
            DB::table('pengurus_organisasi')->insert([
                'id_organisasi' => $idOrganisasi,
                'id_tahun_ajaran' => $tahun,
                'id_siswa' => $this->siswa[$nomorSiswa[$index + 4]],
                'id_jabatan' => $jabatanKoordinator,
                'bidang' => $namaBidang,
            ]);
        }
    }

    private function buatDenah(): void
    {
        $posisi = [
            [1, 1, 'kiri'],
            [1, 1, 'kanan'],
            [1, 2, 'kiri'],
            [1, 2, 'kanan'],
            [2, 1, 'kiri'],
            [2, 1, 'kanan'],
        ];

        foreach ($this->kelas as $namaKelas => $idKelas) {
            if ($namaKelas === 'XI IPA 1') {
                DB::table('denah_kelas')->insert([
                    'id_kelas' => $idKelas,
                    'jumlah_baris' => 3,
                    'jumlah_kolom' => 3,
                    'posisi_meja_guru' => 'depan_kiri',
                    'posisi_pintu' => 'kiri',
                    'berlaku_mulai' => $this->now->copy()->subMonth()->toDateString(),
                    'dibuat_oleh' => $this->idAdmin,
                    'is_aktif' => false,
                ]);
            }

            $idDenah = DB::table('denah_kelas')->insertGetId([
                'id_kelas' => $idKelas,
                'jumlah_baris' => 3,
                'jumlah_kolom' => 3,
                'posisi_meja_guru' => 'depan_tengah',
                'posisi_pintu' => 'kanan',
                'berlaku_mulai' => $this->now->toDateString(),
                'dibuat_oleh' => $this->idAdmin,
                'is_aktif' => true,
            ]);

            foreach ($this->anggota[$namaKelas] as $index => $idSiswa) {
                DB::table('posisi_duduk')->insert([
                    'id_denah' => $idDenah,
                    'id_siswa' => $idSiswa,
                    'baris' => $posisi[$index][0],
                    'kolom' => $posisi[$index][1],
                    'sisi' => $posisi[$index][2],
                ]);
            }
        }
    }

    private function buatPresensi(): void
    {
        $normal = array_values(array_filter($this->jadwal, fn (array $item) => ! $item['demo']));
        $perKelas = [];

        foreach ($normal as $jadwal) {
            $perKelas[$jadwal['nama_kelas']][] = $jadwal;
        }

        $nomorSesi = 0;

        foreach ($perKelas as $namaKelas => $daftarJadwal) {
            foreach (array_slice($daftarJadwal, 0, 2) as $jadwal) {
                foreach ($this->tanggalTerakhir($jadwal['hari']) as $tanggal) {
                    $idSesi = DB::table('sesi_presensi')->insertGetId([
                        'id_jadwal' => $jadwal['id_jadwal'],
                        'tanggal' => $tanggal,
                        'dibuka_oleh' => $jadwal['id_guru'],
                        'dibuka_pada' => $tanggal.' '.$jadwal['jam_mulai'],
                        'ditutup_pada' => $tanggal.' '.$jadwal['jam_selesai'],
                        'status' => 'ditutup',
                    ]);

                    $kodeToken = bin2hex(random_bytes(32));
                    $berlakuMulai = Carbon::parse($tanggal.' '.$jadwal['jam_mulai'])->subMinutes(15);

                    $idToken = DB::table('token_presensi')->insertGetId([
                        'id_sesi' => $idSesi,
                        'kode_token' => $kodeToken,
                        'berlaku_mulai' => $berlakuMulai,
                        'dibuat_pada' => $berlakuMulai,
                        'kedaluwarsa_pada' => $tanggal.' '.$jadwal['jam_selesai'],
                    ]);

                    foreach ($this->anggota[$namaKelas] as $index => $idSiswa) {
                        $status = match (($nomorSesi + $index) % 12) {
                            3, 9 => 'izin',
                            5 => 'sakit',
                            11 => 'alpa',
                            default => 'hadir',
                        };

                        $idPengajuan = null;

                        if ($status === 'izin' || $status === 'sakit') {
                            $idPengajuan = DB::table('pengajuan_izin')->insertGetId([
                                'id_siswa' => $idSiswa,
                                'jenis' => $status,
                                'tanggal_mulai' => $tanggal,
                                'tanggal_selesai' => $tanggal,
                                'alasan' => $status === 'izin'
                                    ? 'Keperluan keluarga yang tidak dapat ditinggalkan.'
                                    : 'Sakit dan disarankan istirahat oleh orang tua.',
                                'lampiran_url' => null,
                                'status' => 'disetujui',
                                'diverifikasi_oleh' => $jadwal['id_guru'],
                                'diajukan_pada' => Carbon::parse($tanggal.' '.$jadwal['jam_mulai'])->subDay(),
                                'diverifikasi_pada' => $tanggal.' '.$jadwal['jam_mulai'],
                            ]);
                        }

                        DB::table('presensi')->insert([
                            'id_sesi' => $idSesi,
                            'id_siswa' => $idSiswa,
                            'status' => $status,
                            'metode' => $status === 'hadir' ? 'barcode' : 'manual',
                            'waktu_presensi' => $status === 'alpa' ? null : $tanggal.' '.$jadwal['jam_mulai'],
                            'id_token' => $status === 'hadir' ? $idToken : null,
                            'id_pengajuan' => $idPengajuan,
                            'diubah_oleh' => null,
                            'catatan' => $status === 'alpa' ? 'Tidak ada keterangan sampai sesi ditutup.' : null,
                        ]);
                    }

                    $nomorSesi++;
                }
            }
        }

        $this->buatPengajuanIzinTambahan();

        $demo = collect($this->jadwal)->firstWhere('demo', true);
        $idSesiDemo = DB::table('sesi_presensi')->insertGetId([
            'id_jadwal' => $demo['id_jadwal'],
            'tanggal' => $this->now->toDateString(),
            'dibuka_oleh' => $demo['id_guru'],
            'dibuka_pada' => $this->now->copy()->subHour(),
            'ditutup_pada' => null,
            'status' => 'dibuka',
        ]);

        $idTokenDemo = DB::table('token_presensi')->insertGetId([
            'id_sesi' => $idSesiDemo,
            // Token harus 64 karakter heksadesimal agar cocok dengan pola rute
            // siswa.presensi.konfirmasi; token buatan sendiri akan menghasilkan
            // tautan QR yang berakhir 404.
            'kode_token' => bin2hex(random_bytes(32)),
            'berlaku_mulai' => $this->now->copy()->subHour(),
            'dibuat_pada' => $this->now->copy()->subHour(),
            'kedaluwarsa_pada' => $this->now->copy()->addHours(6),
        ]);

        foreach (array_slice($this->anggota['XI IPA 1'], 0, 2) as $idSiswa) {
            DB::table('presensi')->insert([
                'id_sesi' => $idSesiDemo,
                'id_siswa' => $idSiswa,
                'status' => 'hadir',
                'metode' => 'barcode',
                'waktu_presensi' => $this->now->copy()->subMinutes(30),
                'id_token' => $idTokenDemo,
                'id_pengajuan' => null,
                'diubah_oleh' => null,
                'catatan' => null,
            ]);
        }
    }

    private function tanggalTerakhir(string $hari, int $jumlah = 3): array
    {
        $peta = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu'];
        $tanggal = $this->now->copy()->startOfDay()->subDay();
        $hasil = [];

        while (count($hasil) < $jumlah) {
            if (($peta[$tanggal->dayOfWeekIso] ?? null) === $hari) {
                $hasil[] = $tanggal->toDateString();
            }

            $tanggal->subDay();
        }

        return array_reverse($hasil);
    }

    private function buatPengajuanIzinTambahan(): void
    {
        $data = [
            [5, 'izin', 2, 2, 'menunggu', null, 'Menghadiri acara keluarga di luar kota.'],
            [11, 'sakit', 2, 4, 'disetujui', $this->guru[1], 'Demam dan perlu istirahat di rumah.'],
            [17, 'izin', 1, 3, 'ditolak', $this->guru[2], 'Mengikuti kegiatan lomba di luar sekolah.'],
        ];

        foreach ($data as [$noSiswa, $jenis, $mulai, $selesai, $status, $verifikator, $alasan]) {
            DB::table('pengajuan_izin')->insert([
                'id_siswa' => $this->siswa[$noSiswa],
                'jenis' => $jenis,
                'tanggal_mulai' => $this->now->copy()->addDays($mulai)->toDateString(),
                'tanggal_selesai' => $this->now->copy()->addDays($selesai)->toDateString(),
                'alasan' => $alasan,
                'lampiran_url' => null,
                'status' => $status,
                'diverifikasi_oleh' => $verifikator,
                'diajukan_pada' => $this->now->copy()->subDay(),
                'diverifikasi_pada' => $status === 'menunggu' ? null : $this->now,
            ]);
        }
    }

    private function buatKas(): void
    {
        $tahun = (int) $this->now->format('Y');
        $periode = [];

        for ($bulan = 7; $bulan <= 12; $bulan++) {
            $periode[] = $tahun.'-'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        }

        $pola = [
            'terverifikasi',
            'terverifikasi',
            'menunggu',
            'terverifikasi',
            'ditolak',
            'terverifikasi',
            'terverifikasi',
            'menunggu',
            'terverifikasi',
            'terverifikasi',
            'belum_bayar',
            'terverifikasi',
        ];

        foreach ($this->kelas as $namaKelas => $idKelas) {
            // Setiap kelas memakai titik mulai pola yang berbeda dan nominal
            // iuran yang berbeda, agar saldo tiap kelas tidak identik. Dengan
            // pola yang sama persis, halaman "Keuangan Semua Kelas" menampilkan
            // angka kembar di semua baris sehingga tampak seperti data salinan.
            $geser = array_search($namaKelas, array_keys($this->kelas), true) ?: 0;
            $nominalIuran = 15000 + ($geser * 5000);

            foreach ($periode as $indexPeriode => $bulan) {
                $tanggalBayar = Carbon::parse($bulan.'-10 10:00:00');

                if ($tanggalBayar->gt($this->now)) {
                    $tanggalBayar = $this->now->copy()->subDays(2)->setTime(10, 0);
                }

                foreach ($this->anggota[$namaKelas] as $indexSiswa => $idSiswa) {
                    $status = $pola[($indexPeriode + $indexSiswa + $geser) % count($pola)];
                    $bukti = in_array($status, ['menunggu', 'ditolak'], true)
                        ? $this->buktiPng($namaKelas, $bulan, $indexSiswa, $status)
                        : null;

                    $idIuran = DB::table('iuran_kas')->insertGetId([
                        'id_kelas' => $idKelas,
                        'id_siswa' => $idSiswa,
                        'periode' => $bulan,
                        'nominal' => $nominalIuran,
                        'status' => $status,
                        'bukti_url' => $bukti,
                        'id_transaksi' => null,
                        'diverifikasi_oleh' => in_array($status, ['terverifikasi', 'ditolak'], true) ? $this->idBendahara : null,
                        'diverifikasi_pada' => in_array($status, ['terverifikasi', 'ditolak'], true) ? $tanggalBayar : null,
                        'catatan' => match ($status) {
                            'terverifikasi' => 'Pembayaran tunai diterima bendahara.',
                            'menunggu' => 'Bukti transfer sudah diunggah, menunggu verifikasi.',
                            'ditolak' => 'Bukti tidak sesuai dengan nominal iuran.',
                            default => null,
                        },
                        'created_at' => $this->now,
                        'updated_at' => $this->now,
                    ]);

                    if ($status === 'terverifikasi') {
                        $idTransaksi = DB::table('transaksi_kas')->insertGetId([
                            'id_kelas' => $idKelas,
                            'jenis' => JenisKas::Pemasukan->value,
                            'kategori' => KategoriKas::IuranRutin->value,
                            'nominal' => $nominalIuran,
                            'tanggal' => $tanggalBayar->toDateString(),
                            'keterangan' => "Iuran kas periode {$bulan} - {$this->namaSiswa($idSiswa)}",
                            'id_siswa' => $idSiswa,
                            'bukti_url' => null,
                            'dicatat_oleh' => $this->idBendahara,
                            'is_batal' => false,
                            'created_at' => $this->now,
                            'updated_at' => $this->now,
                        ]);

                        DB::table('iuran_kas')->where('id_iuran', $idIuran)->update(['id_transaksi' => $idTransaksi]);
                    }
                }
            }

            $this->buatTransaksiTambahan($idKelas, $geser);
        }
    }

    private function buatTransaksiTambahan(int $idKelas, int $geser = 0): void
    {
        // Nominal berbeda per kelas agar ringkasan saldo tidak tampak seragam.
        $kali = 1 + ($geser * 0.15);

        $data = [
            ['pemasukan', KategoriKas::Donasi->value, (int) round(150000 * $kali), $this->now->copy()->subDays(5), 'Donasi kegiatan class meeting'],
            ['pengeluaran', KategoriKas::Perlengkapan->value, (int) round(45000 * $kali), $this->now->copy()->subDays(3), 'Pembelian perlengkapan kebersihan'],
            ['pengeluaran', KategoriKas::Konsumsi->value, (int) round(75000 * $kali), $this->now->copy()->subDay(), 'Konsumsi rapat kelas'],
            ['pemasukan', KategoriKas::Denda->value, (int) round(25000 * $kali), $this->now->copy()->subDays(10), 'Denda keterlambatan piket'],
            ['pengeluaran', KategoriKas::Kegiatan->value, (int) round(120000 * $kali), $this->now->copy()->subDays(20), 'Biaya perlombaan antarkelas'],
        ];

        foreach ($data as [$jenis, $kategori, $nominal, $tanggal, $keterangan]) {
            DB::table('transaksi_kas')->insert([
                'id_kelas' => $idKelas,
                'jenis' => $jenis,
                'kategori' => $kategori,
                'nominal' => $nominal,
                'tanggal' => $tanggal->toDateString(),
                'keterangan' => $keterangan,
                'id_siswa' => null,
                'bukti_url' => null,
                'dicatat_oleh' => $this->idBendahara,
                'is_batal' => false,
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
        }

        DB::table('transaksi_kas')->insert([
            'id_kelas' => $idKelas,
            'jenis' => 'pengeluaran',
            'kategori' => KategoriKas::Lainnya->value,
            'nominal' => 50000,
            'tanggal' => $this->now->copy()->subDays(7)->toDateString(),
            'keterangan' => 'Pembelian perlengkapan yang dibatalkan',
            'id_siswa' => null,
            'bukti_url' => null,
            'dicatat_oleh' => $this->idBendahara,
            'is_batal' => true,
            'alasan_batal' => 'Nota ganda dengan transaksi perlengkapan.',
            'dibatalkan_oleh' => $this->idAdmin,
            'dibatalkan_pada' => $this->now,
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
    }

    private function buktiPng(string $namaKelas, string $periode, int $indexSiswa, string $status): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $folder = storage_path('app/public/kas/bukti');

        if (! is_dir($folder) && ! mkdir($folder, 0775, true) && ! is_dir($folder)) {
            return null;
        }

        $namaFile = 'demo-'.strtolower(preg_replace('/[^a-z0-9]+/i', '-', $namaKelas))
            .'-'.$periode.'-'.$indexSiswa.'-'.$status.'.png';
        $path = $folder.DIRECTORY_SEPARATOR.$namaFile;

        if (! is_file($path)) {
            $gambar = imagecreatetruecolor(640, 420);
            $putih = imagecolorallocate($gambar, 255, 255, 255);
            $biru = imagecolorallocate($gambar, 30, 64, 175);
            $abu = imagecolorallocate($gambar, 229, 231, 235);
            $hitam = imagecolorallocate($gambar, 17, 24, 39);

            imagefill($gambar, 0, 0, $putih);
            imagefilledrectangle($gambar, 0, 0, 640, 90, $biru);
            imagefilledrectangle($gambar, 40, 120, 600, 360, $abu);
            imagestring($gambar, 5, 40, 35, 'BUKTI PEMBAYARAN DEMO', $putih);
            imagestring($gambar, 5, 70, 150, 'Kelas: '.$namaKelas, $hitam);
            imagestring($gambar, 5, 70, 190, 'Periode: '.$periode, $hitam);
            imagestring($gambar, 5, 70, 230, 'Status: '.$status, $hitam);
            imagestring($gambar, 4, 70, 290, 'Dokumen ini dibuat otomatis oleh seeder.', $hitam);

            imagepng($gambar, $path);
            imagedestroy($gambar);
        }

        return 'kas/bukti/'.$namaFile;
    }

    private function namaSiswa(int $idSiswa): string
    {
        return (string) DB::table('siswa')->where('id_siswa', $idSiswa)->value('nama_siswa');
    }

    private function buatPemilihan(int $tahun, int $tahunLalu): void
    {
        $idOsis = $this->organisasi(
            'OSIS',
            'OSIS',
            'Organisasi Siswa Intra Sekolah SMA Negeri 1 Kabanjahe.',
            $this->guru[0],
        );

        $idMpk = $this->organisasi(
            'MPK',
            'MPK',
            'Majelis Perwakilan Kelas SMA Negeri 1 Kabanjahe.',
            $this->guru[1],
        );

        $this->pemilihanOsisBerlangsung($idOsis, $tahun);
        $this->pemilihanOsisSelesai($idOsis, $tahunLalu);
        $this->pemilihanMpkDraf($idMpk, $tahun);
    }

    private function pemilihanOsisBerlangsung(int $idOrganisasi, int $tahun): void
    {
        $judul = 'Pemilihan Ketua OSIS 2026/2027';
        $pemilihan = DB::table('pemilihan')->where('judul', $judul)->first();

        if ($pemilihan) {
            $jumlahSuara = DB::table('suara')->where('id_pemilihan', $pemilihan->id_pemilihan)->count();

            if ($pemilihan->status === 'berlangsung' && $jumlahSuara === 0) {
                $this->kembalikanKeDraf((int) $pemilihan->id_pemilihan);
                $pemilihan = DB::table('pemilihan')->where('id_pemilihan', $pemilihan->id_pemilihan)->first();
            }
        } else {
            $idPemilihan = DB::table('pemilihan')->insertGetId([
                'id_organisasi' => $idOrganisasi,
                'id_tahun_ajaran' => $tahun,
                'judul' => $judul,
                'deskripsi' => 'Pemilihan Ketua dan Wakil Ketua OSIS periode 2026/2027. Pilih satu pasangan calon.',
                'waktu_mulai' => $this->now->copy()->subHour(),
                'waktu_selesai' => $this->now->copy()->addDays(7),
                'status' => 'draf',
                'dibuat_oleh' => $this->idAdmin,
            ]);

            $pemilihan = DB::table('pemilihan')->where('id_pemilihan', $idPemilihan)->first();
        }

        if ($pemilihan->status === 'draf') {
            DB::table('pemilihan')->where('id_pemilihan', $pemilihan->id_pemilihan)->update([
                'waktu_mulai' => $this->now->copy()->subHour(),
                'waktu_selesai' => $this->now->copy()->addDays(7),
            ]);

            $this->isiKandidat((int) $pemilihan->id_pemilihan, [
                [1, 2],
                [4, 5],
                [7, 8],
            ]);
            $this->daftarkanSemuaPemilih((int) $pemilihan->id_pemilihan);
            $this->tunjukPanitia((int) $pemilihan->id_pemilihan);
            $this->bukaPemilihan((int) $pemilihan->id_pemilihan);
        }

        $pemilihan = DB::table('pemilihan')->where('id_pemilihan', $pemilihan->id_pemilihan)->first();
        $jumlahPemilih = DB::table('daftar_pemilih')->where('id_pemilihan', $pemilihan->id_pemilihan)->count();
        $target = (int) ceil($jumlahPemilih * 0.6);
        $sudah = DB::table('daftar_pemilih')
            ->where('id_pemilihan', $pemilihan->id_pemilihan)
            ->where('sudah_memilih', true)
            ->count();

        if (
            $pemilihan->status === 'berlangsung'
            && $this->now->gte(Carbon::parse($pemilihan->waktu_mulai))
            && $this->now->lt(Carbon::parse($pemilihan->waktu_selesai))
            && $sudah < $target
        ) {
            $this->rekamSuara((int) $pemilihan->id_pemilihan, $target - $sudah);
        }
    }

    private function pemilihanOsisSelesai(int $idOrganisasi, int $tahunLalu): void
    {
        $judul = 'Pemilihan Ketua OSIS 2025/2026';
        $pemilihan = DB::table('pemilihan')->where('judul', $judul)->first();

        if ($pemilihan) {
            if ($pemilihan->status === 'berlangsung') {
                $this->tutupPemilihan((int) $pemilihan->id_pemilihan);
            }

            return;
        }

        $idPemilihan = DB::table('pemilihan')->insertGetId([
            'id_organisasi' => $idOrganisasi,
            'id_tahun_ajaran' => $tahunLalu,
            'judul' => $judul,
            'deskripsi' => 'Arsip pemilihan Ketua dan Wakil Ketua OSIS periode 2025/2026.',
            'waktu_mulai' => $this->now->copy()->subHours(2),
            'waktu_selesai' => $this->now->copy()->addHours(2),
            'status' => 'draf',
            'dibuat_oleh' => $this->idAdmin,
        ]);

        $this->isiKandidat($idPemilihan, [
            [13, 14],
            [15, 16],
            [17, 18],
        ]);
        $this->daftarkanSemuaPemilih($idPemilihan);
        $this->tunjukPanitia($idPemilihan);
        $this->bukaPemilihan($idPemilihan);
        $this->rekamSuara($idPemilihan, 24);
        $this->tutupPemilihan($idPemilihan);
    }

    private function pemilihanMpkDraf(int $idOrganisasi, int $tahun): void
    {
        $judul = 'Pemilihan Ketua MPK 2026/2027';
        $pemilihan = DB::table('pemilihan')->where('judul', $judul)->first();

        if (! $pemilihan) {
            $idPemilihan = DB::table('pemilihan')->insertGetId([
                'id_organisasi' => $idOrganisasi,
                'id_tahun_ajaran' => $tahun,
                'judul' => $judul,
                'deskripsi' => 'Pemilihan Ketua dan Wakil Ketua MPK periode 2026/2027 masih dalam tahap persiapan.',
                'waktu_mulai' => $this->now->copy()->addDay(),
                'waktu_selesai' => $this->now->copy()->addDays(8),
                'status' => 'draf',
                'dibuat_oleh' => $this->idAdmin,
            ]);

            $pemilihan = DB::table('pemilihan')->where('id_pemilihan', $idPemilihan)->first();
        }

        if ($pemilihan->status !== 'draf') {
            return;
        }

        DB::table('pemilihan')->where('id_pemilihan', $pemilihan->id_pemilihan)->update([
            'waktu_mulai' => $this->now->copy()->addDay(),
            'waktu_selesai' => $this->now->copy()->addDays(8),
        ]);

        $this->isiKandidat((int) $pemilihan->id_pemilihan, [
            [19, 20],
            [21, 22],
        ]);
        $this->daftarkanSemuaPemilih((int) $pemilihan->id_pemilihan);
        $this->tunjukPanitia((int) $pemilihan->id_pemilihan);

        $sudahAdaLog = DB::table('log_pemilihan')
            ->where('id_pemilihan', $pemilihan->id_pemilihan)
            ->where('aksi', 'DRAFT_DIBUAT')
            ->exists();

        if (! $sudahAdaLog) {
            DB::table('log_pemilihan')->insert([
                'id_pemilihan' => $pemilihan->id_pemilihan,
                'id_user' => $this->idAdmin,
                'aksi' => 'DRAFT_DIBUAT',
                'status_lama' => null,
                'status_baru' => 'draf',
                'keterangan' => 'Draf pemilihan MPK dibuat dan menunggu jadwal pembukaan.',
                'dibuat_pada' => $this->now,
            ]);
        }
    }

    private function isiKandidat(int $idPemilihan, array $pasangan): void
    {
        foreach ($pasangan as $index => [$ketua, $wakil]) {
            DB::table('kandidat')->updateOrInsert(
                [
                    'id_pemilihan' => $idPemilihan,
                    'nomor_urut' => $index + 1,
                ],
                [
                    'id_siswa_ketua' => $this->siswa[$ketua],
                    'id_siswa_wakil' => $this->siswa[$wakil],
                    'visi' => 'Mewujudkan organisasi yang aktif, terbuka, dan dekat dengan siswa.',
                    'misi' => 'Menambah kegiatan bersama; membuka forum aspirasi; menjaga kebersihan dan kekeluargaan.',
                    'foto_url' => null,
                ],
            );
        }
    }

    private function daftarkanSemuaPemilih(int $idPemilihan): void
    {
        $baris = [];

        foreach ($this->siswa as $idSiswa) {
            $baris[] = [
                'id_pemilihan' => $idPemilihan,
                'id_siswa' => $idSiswa,
                'sudah_memilih' => false,
                'waktu_memilih' => null,
            ];
        }

        DB::table('daftar_pemilih')->insertOrIgnore($baris);
    }

    private function tunjukPanitia(int $idPemilihan): void
    {
        foreach ([$this->idAdmin, $this->guru[0], $this->guru[1]] as $idUser) {
            DB::table('panitia_pemilihan')->insertOrIgnore([
                'id_pemilihan' => $idPemilihan,
                'id_user' => $idUser,
            ]);
        }
    }

    private function bukaPemilihan(int $idPemilihan): void
    {
        DB::statement('CALL sp_buka_pemilihan(?, ?, @status)', [$idPemilihan, $this->idAdmin]);
        $status = DB::selectOne('SELECT @status AS status')->status;

        if ($status !== 'BERHASIL') {
            throw new RuntimeException("Gagal membuka pemilihan {$idPemilihan}: {$status}");
        }
    }

    private function tutupPemilihan(int $idPemilihan): void
    {
        DB::statement('CALL sp_tutup_pemilihan(?, ?, @status, @jumlah)', [$idPemilihan, $this->idAdmin]);
        $hasil = DB::selectOne('SELECT @status AS status, @jumlah AS jumlah');

        if ($hasil->status !== 'BERHASIL') {
            throw new RuntimeException("Gagal menutup pemilihan {$idPemilihan}: {$hasil->status}");
        }
    }

    private function kembalikanKeDraf(int $idPemilihan): void
    {
        DB::statement('CALL sp_kembalikan_ke_draf(?, ?, @status)', [$idPemilihan, $this->idAdmin]);
        $status = DB::selectOne('SELECT @status AS status')->status;

        if ($status !== 'BERHASIL') {
            throw new RuntimeException("Gagal mengembalikan pemilihan {$idPemilihan} ke draf: {$status}");
        }
    }

    private function rekamSuara(int $idPemilihan, int $jumlah): void
    {
        $idKandidat = DB::table('kandidat')
            ->where('id_pemilihan', $idPemilihan)
            ->orderBy('nomor_urut')
            ->pluck('id_kandidat')
            ->all();

        if ($idKandidat === []) {
            throw new RuntimeException("Pemilihan {$idPemilihan} belum memiliki kandidat.");
        }

        $pemilih = DB::table('daftar_pemilih')
            ->where('id_pemilihan', $idPemilihan)
            ->where('sudah_memilih', false)
            ->orderBy('id_siswa')
            ->limit($jumlah)
            ->pluck('id_siswa')
            ->all();

        // Suara dibagi mengikuti bobot menurun, bukan bergilir rata. Pembagian
        // bergilir (index % jumlah kandidat) membuat semua kandidat memperoleh
        // suara sama banyak sehingga hasil pemilihan selalu berakhir seri dan
        // badge "Terbanyak" muncul pada semua kandidat.
        $bobot = $this->bobotSuara(count($idKandidat));
        $total = count($pemilih);
        $kuota = [];
        $sisa = $total;

        foreach ($bobot as $i => $bagian) {
            $kuota[$i] = (int) floor($total * $bagian);
            $sisa -= $kuota[$i];
        }

        // Sisa pembulatan dibagikan satu per satu mulai kandidat berbobot
        // terbesar agar urutan perolehan tetap menurun dan tidak seri.
        for ($i = 0; $sisa > 0; $i++, $sisa--) {
            $kuota[$i % count($kuota)]++;
        }

        $antrean = [];
        foreach ($idKandidat as $i => $id) {
            for ($n = 0; $n < ($kuota[$i] ?? 0); $n++) {
                $antrean[] = $id;
            }
        }

        // Sebar kandidat secara berselang agar suara tidak menumpuk berurutan
        // pada satu kandidat (urutan pencatatan tidak memengaruhi hasil).
        shuffle($antrean);

        foreach ($pemilih as $index => $idSiswa) {
            $idPilihan = $antrean[$index] ?? $idKandidat[0];

            DB::statement('CALL sp_rekam_suara(?, ?, ?, @status)', [$idPemilihan, $idSiswa, $idPilihan]);
            $status = DB::selectOne('SELECT @status AS status')->status;

            if ($status !== 'BERHASIL') {
                throw new RuntimeException("Gagal merekam suara pemilihan {$idPemilihan}: {$status}");
            }
        }
    }

    /**
     * Bobot perolehan suara per nomor urut kandidat (menurun, total 1.0).
     *
     * @return list<float>
     */
    private function bobotSuara(int $jumlahKandidat): array
    {
        return match (true) {
            $jumlahKandidat <= 1 => [1.0],
            $jumlahKandidat === 2 => [0.58, 0.42],
            $jumlahKandidat === 3 => [0.46, 0.33, 0.21],
            default => array_map(
                fn (int $i) => 1 / ($i + 1),
                range(0, $jumlahKandidat - 1)
            ),
        };
    }
}
