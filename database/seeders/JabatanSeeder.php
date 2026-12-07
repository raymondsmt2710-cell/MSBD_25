<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            [
                'nama_jabatan' => 'Ketua Kelas',
                'kode' => 'ketua_kelas',
                'lingkup' => 'kelas',
                'kuota' => 1,
                'urutan' => 1,
                'fungsi' => 'Mengoordinasikan kegiatan kelas, memimpin rapat, dan menjadi penghubung utama dengan wali kelas.',
            ],
            [
                'nama_jabatan' => 'Wakil Ketua Kelas',
                'kode' => 'wakil_ketua_kelas',
                'lingkup' => 'kelas',
                'kuota' => 1,
                'urutan' => 2,
                'fungsi' => 'Membantu ketua kelas dan menggantikan tugas ketua saat berhalangan.',
            ],
            [
                'nama_jabatan' => 'Sekretaris',
                'kode' => 'sekretaris_kelas',
                'lingkup' => 'kelas',
                'kuota' => 1,
                'urutan' => 3,
                'fungsi' => 'Mengelola administrasi kelas, daftar anggota, agenda, dan notulen rapat.',
            ],
            [
                'nama_jabatan' => 'Bendahara',
                'kode' => 'bendahara_kelas',
                'lingkup' => 'kelas',
                'kuota' => 1,
                'urutan' => 4,
                'fungsi' => 'Mengelola iuran dan kas kelas serta mencatat pemasukan dan pengeluaran.',
            ],
            [
                'nama_jabatan' => 'Seksi Kebersihan',
                'kode' => 'seksi_kebersihan',
                'lingkup' => 'kelas',
                'kuota' => 1,
                'urutan' => 5,
                'fungsi' => 'Mengoordinasikan kebersihan dan kerapian kelas.',
            ],
            [
                'nama_jabatan' => 'Seksi Keamanan',
                'kode' => 'seksi_keamanan',
                'lingkup' => 'kelas',
                'kuota' => 1,
                'urutan' => 6,
                'fungsi' => 'Mengoordinasikan keamanan dan ketertiban kelas.',
            ],
            [
                'nama_jabatan' => 'Ketua',
                'kode' => 'ketua_organisasi',
                'lingkup' => 'organisasi',
                'kuota' => 1,
                'urutan' => 1,
                'fungsi' => 'Memimpin organisasi, mengoordinasikan pengurus, dan menetapkan program kerja.',
            ],
            [
                'nama_jabatan' => 'Wakil Ketua',
                'kode' => 'wakil_ketua_organisasi',
                'lingkup' => 'organisasi',
                'kuota' => 1,
                'urutan' => 2,
                'fungsi' => 'Membantu ketua organisasi dan menggantikan tugas ketua saat berhalangan.',
            ],
            [
                'nama_jabatan' => 'Sekretaris',
                'kode' => 'sekretaris_organisasi',
                'lingkup' => 'organisasi',
                'kuota' => 1,
                'urutan' => 3,
                'fungsi' => 'Mengelola administrasi, notulen, dan arsip organisasi.',
            ],
            [
                'nama_jabatan' => 'Bendahara',
                'kode' => 'bendahara_organisasi',
                'lingkup' => 'organisasi',
                'kuota' => 1,
                'urutan' => 4,
                'fungsi' => 'Mengelola keuangan organisasi dan menyusun laporan penggunaan dana.',
            ],
            [
                'nama_jabatan' => 'Koordinator Bidang',
                'kode' => 'koordinator_bidang',
                'lingkup' => 'organisasi',
                'kuota' => 5,
                'urutan' => 5,
                'fungsi' => 'Mengoordinasikan pelaksanaan kegiatan pada bidang yang ditetapkan.',
            ],
        ];

        foreach ($daftar as $jabatan) {
            DB::table('jabatan')->updateOrInsert(
                ['nama_jabatan' => $jabatan['nama_jabatan'], 'lingkup' => $jabatan['lingkup']],
                $jabatan
            );
        }
    }
}
