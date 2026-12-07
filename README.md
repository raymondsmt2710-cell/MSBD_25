# Sistem E-Learning Berbasis Web pada SMAN 1 Kabanjahe

Tugas Besar Mata Kuliah **Manajemen Sistem Basis Data**
Fakultas Ilmu Komputer dan Teknologi Informasi, Universitas Sumatera Utara

> **Status:** Tahap 1 – Perencanaan (Bab I & II)

---

## Deskripsi Proyek

SMAN 1 Kabanjahe belum memiliki sistem pembelajaran digital yang terpadu. Kegiatan penunjang pembelajaran seperti presensi, pencatatan kas kelas, dan informasi kelas masih dikelola secara manual dan terpisah-pisah. Proyek ini merancang sebuah **sistem e-learning berbasis web** dengan **basis data terpusat** yang terstruktur, konsisten, dan aman untuk mendukung kegiatan sekolah.

## Fitur Utama

| No | Fitur | Deskripsi Singkat |
| --- | --- | --- |
| 1 | Presensi QR per sesi | Pencatatan kehadiran dengan QR sesi; satu siswa hanya tercatat sekali per sesi, dilengkapi perekaman lokasi dan wadah pengajuan alasan ketidakhadiran |
| 2 | Roster kelas digital | Penyajian daftar siswa dan jadwal kelas secara digital |
| 3 | Pemilihan suara elektronik | Pemungutan dan rekapitulasi suara Badan Pengurus Harian organisasi sekolah |
| 4 | Pencatatan kas kelas | Pencatatan pemasukan dan pengeluaran kas kelas secara transparan |
| 5 | Perangkat organisasi dan kelas | Penyajian struktur dan peran pengurus kelas serta organisasi |
| 6 | Denah kelas | Penyajian tata letak tempat duduk siswa |
| 7 | Pemantauan orang tua/wali | Akun hanya-baca untuk melihat status dan riwayat kehadiran anak |

## Pengguna Sistem

- Siswa
- Bendahara kelas
- Guru / wali kelas
- Pengurus organisasi / panitia pemilihan
- Administrator sistem
- Orang tua/wali siswa

## Batasan Masalah

- Tidak mencakup pengelolaan nilai akademik siswa
- Presensi hanya untuk siswa (bukan guru/staf)
- Pencatatan keuangan terbatas pada kas kelas
- Pemantauan orang tua/wali bersifat hanya-baca dan tanpa notifikasi di luar aplikasi (SMS/aplikasi pesan)
- Ruang lingkup terbatas pada SMAN 1 Kabanjahe

## Teknologi yang Direncanakan

- **Framework:** Laravel (PHP)
- **DBMS:** MySQL / PostgreSQL (relasional)
- **Aplikasi:** Web (dapat diakses melalui peramban, responsif untuk ponsel)
- **Pendukung:** Pustaka pembuatan QR code (bacon/bacon-qr-code), perangkat desain diagram (ERD & DFD)

## Instalasi dan Menjalankan Proyek

```bash
# 1. Clone repository
git clone <url-repository>
cd <nama-folder>

# 2. Pasang dependensi
composer install
npm install

# 3. Salin dan atur konfigurasi environment
cp .env.example .env
php artisan key:generate

# 4. Atur koneksi database pada file .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)

# 5. Jalankan migrasi dan seeder
#    Perintah ini sudah membuat seluruh akun demo, termasuk `bendahara`
#    (peran Siswa Bendahara Kas). Semua sandi: `password`.
php artisan migrate --seed

# 5b. Wajib sekali per mesin: agar foto bukti pembayaran dapat dibuka
php artisan storage:link

# 6. Jalankan aplikasi
npm run dev
php artisan serve
```

Aplikasi dapat diakses di `http://localhost:8000`.

### Menjalankan dengan MySQL (Laragon)

Fitur presensi memakai view, function, procedure, dan trigger MySQL, jadi aplikasi
sebaiknya dijalankan dengan MySQL. Konfigurasi MySQL disimpan terpisah di `.env.mysql`
sehingga `.env` bawaan (SQLite) tidak berubah.

Validasi radius presensi bersifat opsional. Isi `SEKOLAH_LATITUDE`,
`SEKOLAH_LONGITUDE`, dan `SEKOLAH_RADIUS_METER` di `.env` untuk menolak pemindaian
di luar area sekolah. Tanpa konfigurasi ini, lokasi hanya direkam sebagai bukti
dan dapat diperiksa guru.

```bash
# 0. Buat salinan konfigurasi MySQL, lalu isi DB_CONNECTION=mysql, DB_DATABASE,
#    DB_USERNAME, DB_PASSWORD, DB_USERNAME_* dan DB_PASSWORD_* untuk akun per peran
cp .env .env.mysql
```
# 1. Buat database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS elearning_smansa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 2. Jalankan migrasi (termasuk view/function/procedure/trigger/index/user & grant) dan data demo lengkap
#    `DatabaseSeeder` menjalankan `JabatanSeeder` + `DemoLengkapSeeder`.
php artisan migrate:fresh --seed --env=mysql --force

# 3. Build aset frontend (sekali saja / setiap kali aset berubah)
npm run build

# 4. Jalankan server
php artisan serve --env=mysql --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. Semua akun demo memakai password `password`:

| Username | Peran | Kegunaan |
| --- | --- | --- |
| `admin` | Administrator | Semua modul: kas, denah, dashboard, akun |
| `guru1`–`guru4` | Guru / wali kelas | Buka sesi presensi, tampilkan QR, lihat rekap |
| `siswa1` | Siswa (Ketua Kelas XI IPA 1) | Riwayat presensi, melihat kas dan denah kelas (hanya-baca) |
| `siswa2`–`siswa23` | Siswa | Presensi, pemilihan, kas dan denah sesuai kelas |
| `siswa4` | Siswa (Bendahara Kelas XI IPA 1) | Catat dan verifikasi kas kelas |
| `ortu1`–`ortu3` | Orang tua/wali | Lihat presensi, kas, dan denah anak (hanya-baca) |
| `bendahara` | Siswa Bendahara Kas (XI IPA 2) | Kelola kas kelasnya: catat transaksi, verifikasi iuran |

Seeder juga menyiapkan 4 kelas, 24 siswa, 4 guru, 3 orang tua, jadwal, sesi
presensi, iuran kas, denah, pengurus kelas/organisasi, serta tiga pemilihan
(OSIS berlangsung, OSIS selesai, MPK draf).

### Orang tua melaporkan pembayaran iuran

Orang tua **tidak** membayar lewat aplikasi dan **tidak** memverifikasi apa pun.
Alurnya:

1. Orang tua membuka halaman kas. Yang tampil hanya baris **anaknya sendiri**.
2. Klik sel iuran anaknya -> pilih foto bukti transfer. Status menjadi
   **Menunggu**. Uang belum dihitung sebagai pemasukan.
3. Bendahara membuka bukti tersebut (tautan "bukti" pada sel), lalu
   **memverifikasi** atau menolaknya. Baru pada titik ini transaksi kas dibuat.

Batas yang dijaga (diuji di `IuranOrangTuaTest`): orang tua tidak pernah
mendapat hak kelola, tidak dapat melaporkan untuk anak orang lain, dan tidak
dapat mengubah status menjadi terverifikasi.

> **Catatan teknis:** unggah bukti memerlukan `public/storage` yang tertaut.
> Jalankan `php artisan storage:link` sekali di setiap mesin.

### Peran "Siswa Bendahara Kas"

Selain empat peran bawaan (`admin`, `guru`, `siswa`, `orang_tua`), tersedia peran
`bendahara_kas`. Akun ini **tetap siswa** — profilnya baris di tabel `siswa`,
sehingga presensi, perangkat, dan pemilihan berjalan seperti biasa — tetapi
mendapat hak tambahan untuk mengelola kas **kelasnya sendiri**: mencatat dan
membatalkan transaksi, membuat tagihan iuran, serta memverifikasi/membatalkan
iuran. Hak ini diberikan jika akun memakai peran `bendahara_kas` **atau** siswa
tersebut menjabat sebagai bendahara di kelasnya. Hak tersebut tidak bergantung
pada peran Ketua Kelas dan tidak memberi akses ke panel administrator maupun
kelas lain.

Untuk membuatnya: **Admin → Akun Pengguna → Tambah**, pilih peran
"Siswa Bendahara Kas", lalu lengkapi profil siswanya seperti akun siswa biasa.

## Metodologi Pengembangan

Model **Waterfall** (SDLC) dengan tahapan:

1. Perencanaan (Bab I & II)
2. Analisis (Bab III)
3. Perancangan (Bab III)
4. Implementasi (Bab IV)
5. Pengujian (Bab IV)
6. Pemeliharaan (Bab V)

## Rencana Proyek

| Tahap | Waktu | Milestone |
| --- | --- | --- |
| Perencanaan | Minggu 1–2 | Laporan Bab I dan II |
| Analisis | Minggu 3 | Dokumen kebutuhan dan DFD |
| Perancangan | Minggu 4–5 | ERD dan desain tabel final |
| Implementasi | Minggu 6 | Basis data dan aplikasi berjalan |
| Pengujian dan evaluasi | Minggu 7 | Hasil uji dan evaluasi |
| Laporan akhir | Minggu 8 | Laporan akhir |

## Anggota Kelompok

**Kelompok 2 – Kelas KOM A**
Dosen Pengampu: Dedy Arisandi S.T., M.Kom.

| No. | Nama | NIM | GitHub |
| --- | --- | --- | --- |
| 1 | Ryan Fredryck Ginting | 251402075 | [@RynFrr](https://github.com/RynFrr) |
| 2 | Raymond Ganda Parsaoran Simarmata | 251402078 | [@raymondsmt2710-cell](https://github.com/raymondsmt2710-cell) |
| 3 | Charles | 251402081 | [@kamitsuki18384](https://github.com/kamitsuki18384) |
| 4 | Alvin Benyamin Sigalingging | 251402113 | [@41vin-cyber](https://github.com/41vin-cyber) |
| 5 | Ryan Dani Stepanus Girsang | 251402140 | [@ryan25-girsang](https://github.com/ryan25-girsang) |

## Informasi Akademik

- **Mata Kuliah:** Manajemen Sistem Basis Data
- **Periode:** Semester Ganjil 2026/2027
- **Kelompok:** 2
- **Institusi:** Universitas Sumatera Utara, Medan

## Struktur Repository

Struktur mengikuti standar Laravel, dengan tambahan folder `docs/` dan `sql/`.

```
├── app/                # Model, controller, middleware, dan logika aplikasi
├── bootstrap/
├── config/             # Konfigurasi aplikasi
├── database/
│   ├── migrations/     # Skema tabel (DDL)
│   ├── seeders/        # Data awal (DML)
│   └── factories/
├── docs/               # Laporan, diagram konteks, DFD, ERD, kamus data
├── public/
├── resources/
│   └── views/          # Tampilan (Blade)
├── routes/             # Definisi rute (web.php)
├── sql/                # Skrip SQL manual: DCL, TCL, view, trigger, prosedur
├── storage/
├── tests/              # Pengujian fungsional
├── .env.example
├── composer.json
└── README.md
```

---

© 2026 Kelompok 2 – Universitas Sumatera Utara
