<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusPresensiRapat;
use App\Enums\StatusRapat;
use App\Models\Rapat;
use App\Models\RapatPresensi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MembuatSekolah;
use Tests\TestCase;

class RapatTest extends TestCase
{
    use MembuatSekolah, RefreshDatabase;

    private array $sekolah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sekolah = $this->buatSekolah();
    }

    public function test_sekretaris_dapat_membuat_rapat_draft(): void
    {
        $this->actingAs($this->sekolah['sekretaris'])
            ->post(route('siswa.rapat.store'), [
                'id_kelas' => $this->sekolah['kelas']->id_kelas,
                'judul' => 'Rapat Evaluasi Bulanan',
                'tanggal' => '2026-12-10',
                'jenis' => 'kelas',
            ])
            ->assertRedirect(route('siswa.rapat.index'));

        $rapat = Rapat::first();
        $this->assertSame(StatusRapat::Draft, $rapat->status);
        $this->assertSame($this->sekolah['sekretaris']->id_user, $rapat->dibuat_oleh);
    }

    public function test_siswa_biasa_tidak_dapat_membuat_rapat(): void
    {
        $this->actingAs($this->sekolah['anggota'])
            ->post(route('siswa.rapat.store'), [
                'id_kelas' => $this->sekolah['kelas']->id_kelas,
                'judul' => 'Rapat Liar',
                'tanggal' => '2026-12-10',
                'jenis' => 'kelas',
            ])
            ->assertForbidden();
    }

    public function test_daftar_rapat_hanya_menampilkan_kelas_yang_boleh_dilihat(): void
    {
        Rapat::create([
            'id_kelas' => $this->sekolah['kelasLain']->id_kelas,
            'judul' => 'Rapat Kelas Lain',
            'tanggal' => '2026-12-10',
            'jenis' => 'kelas',
            'dibuat_oleh' => $this->sekolah['ketua']->id_user,
        ]);

        $this->actingAs($this->sekolah['anggota'])
            ->get(route('siswa.rapat.index'))
            ->assertOk()
            ->assertDontSee('Rapat Kelas Lain');
    }

    public function test_siswa_tidak_dapat_membuka_rapat_kelas_lain(): void
    {
        $rapat = Rapat::create([
            'id_kelas' => $this->sekolah['kelasLain']->id_kelas,
            'judul' => 'Rapat Tertutup',
            'tanggal' => '2026-12-10',
            'jenis' => 'kelas',
            'dibuat_oleh' => $this->sekolah['ketua']->id_user,
        ]);

        $this->actingAs($this->sekolah['anggota'])
            ->get(route('siswa.rapat.show', $rapat))
            ->assertForbidden();
    }

    public function test_sekretaris_membuka_rapat_dan_mengisi_presensi_lalu_notulen(): void
    {
        $rapat = $this->rapatDraft();

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.buka', $rapat))
            ->assertRedirect();

        $this->assertSame(StatusRapat::Terbuka, $rapat->fresh()->status);

        $payload = collect($this->sekolah['siswa'])->map(fn ($s) => [
            'id_siswa' => $s->id_siswa,
            'status' => 'hadir',
        ])->all();

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.presensi', $rapat), ['presensi' => $payload])
            ->assertRedirect();

        $this->assertCount(4, $rapat->fresh()->presensi);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.notulen', $rapat), ['notulen' => 'Keputusan: iuran naik.'])
            ->assertRedirect();

        $this->assertSame('Keputusan: iuran naik.', $rapat->fresh()->notulen);
    }

    public function test_siswa_biasa_tidak_dapat_mencatat_presensi(): void
    {
        $rapat = $this->rapatDraft();

        $this->actingAs($this->sekolah['anggota'])
            ->patch(route('siswa.rapat.presensi', $rapat), ['presensi' => []])
            ->assertForbidden();
    }

    public function test_ketua_tidak_dapat_mengisi_notulen(): void
    {
        $rapat = $this->rapatDraft();

        $this->actingAs($this->sekolah['ketua'])
            ->patch(route('siswa.rapat.notulen', $rapat), ['notulen' => 'Diubah ketua.'])
            ->assertForbidden();
    }

    public function test_presensi_menolak_siswa_di_luar_kelas_rapat(): void
    {
        $rapat = $this->rapatDraft();
        $luar = $this->siswaLuarKelas();

        $this->actingAs($this->sekolah['sekretaris'])
            ->patchJson(route('siswa.rapat.presensi', $rapat), ['presensi' => [
                ['id_siswa' => $this->sekolah['siswa'][0]->id_siswa, 'status' => 'hadir'],
                ['id_siswa' => $luar->id_siswa, 'status' => 'hadir'],
            ]])
            ->assertStatus(422);
    }

    public function test_notulen_html_dirender_sebagai_teks(): void
    {
        $rapat = $this->rapatDraft();

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.notulen', $rapat), ['notulen' => '<script>alert(1)</script>']);

        $this->actingAs($this->sekolah['ketua'])
            ->get(route('siswa.rapat.show', $rapat))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_tutup_menolak_rapat_tanpa_notulen(): void
    {
        $rapat = $this->rapatDraft();
        $rapat->update(['status' => StatusRapat::Terbuka]);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.tutup', $rapat))
            ->assertRedirect()
            ->assertSessionHas('error', 'Notulen wajib diisi sebelum rapat ditutup.');

        $this->assertSame(StatusRapat::Terbuka, $rapat->fresh()->status);
    }

    public function test_alur_lengkap_sampai_disahkan_dan_terkunci(): void
    {
        $rapat = $this->rapatDraft();
        $rapat->update(['status' => StatusRapat::Terbuka, 'notulen' => 'Notulen final.']);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.tutup', $rapat))
            ->assertRedirect();
        $this->assertSame(StatusRapat::Ditutup, $rapat->fresh()->status);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.sahkan', $rapat))
            ->assertForbidden();

        $this->actingAs($this->sekolah['ketua'])
            ->patch(route('siswa.rapat.sahkan', $rapat))
            ->assertRedirect();

        $segar = $rapat->fresh();
        $this->assertSame(StatusRapat::Disahkan, $segar->status);
        $this->assertSame($this->sekolah['ketua']->id_user, $segar->disahkan_oleh);
        $this->assertNotNull($segar->disahkan_pada);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.notulen', $rapat), ['notulen' => 'Diubah setelah sah.'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('Notulen final.', $rapat->fresh()->notulen);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patchJson(route('siswa.rapat.presensi', $rapat), ['presensi' => []])
            ->assertStatus(422);
    }

    public function test_sahkan_dua_kali_dan_tutup_dari_draft_ditolak(): void
    {
        $rapat = $this->rapatDraft();
        $rapat->update(['status' => StatusRapat::Ditutup, 'notulen' => 'Final.']);

        $this->actingAs($this->sekolah['ketua'])
            ->patch(route('siswa.rapat.sahkan', $rapat))
            ->assertRedirect();

        $this->actingAs($this->sekolah['ketua'])
            ->patch(route('siswa.rapat.sahkan', $rapat))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(StatusRapat::Disahkan, $rapat->fresh()->status);

        $lain = $this->rapatDraft();

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.tutup', $lain))
            ->assertRedirect()
            ->assertSessionHas('error', 'Hanya rapat terbuka yang dapat ditutup.');
    }

    public function test_siswa_biasa_hanya_melihat_baris_presensinya_sendiri(): void
    {
        $rapat = $this->rapatDraft();
        $rapat->update(['status' => StatusRapat::Terbuka]);

        foreach ($this->sekolah['siswa'] as $s) {
            RapatPresensi::create([
                'id_rapat' => $rapat->id_rapat,
                'id_siswa' => $s->id_siswa,
                'status' => 'hadir',
                'dicatat_oleh' => $this->sekolah['sekretaris']->id_user,
            ]);
        }

        $this->actingAs($this->sekolah['anggota'])
            ->get(route('siswa.rapat.show', $rapat))
            ->assertOk()
            ->assertSee($this->sekolah['siswa'][2]->nama_siswa)
            ->assertDontSee($this->sekolah['siswa'][0]->nama_siswa);
    }

    public function test_ketua_dan_sekretaris_kelas_lain_tidak_dapat_mengubah_rapat(): void
    {
        $rapat = Rapat::create([
            'id_kelas' => $this->sekolah['kelasLain']->id_kelas,
            'judul' => 'Rapat Kelas Lain',
            'tanggal' => '2026-12-10',
            'jenis' => 'kelas',
            'dibuat_oleh' => $this->sekolah['ketua']->id_user,
        ]);

        $this->actingAs($this->sekolah['ketua'])
            ->patch(route('siswa.rapat.buka', $rapat))
            ->assertForbidden();
    }

    public function test_simpan_presensi_tanpa_status_tidak_menandai_hadir_semua(): void
    {
        $rapat = $this->rapatDraft();
        $rapat->update(['status' => StatusRapat::Terbuka]);

        $siswaIzin = $this->sekolah['siswa'][0];
        $siswaBelum = $this->sekolah['siswa'][1];

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.presensi', $rapat), ['presensi' => [
                ['id_siswa' => $siswaIzin->id_siswa, 'status' => 'izin'],
                ['id_siswa' => $siswaBelum->id_siswa, 'status' => ''],
            ]])
            ->assertRedirect();

        $tersimpan = $rapat->fresh()->presensi;

        $this->assertCount(1, $tersimpan);
        $this->assertSame($siswaIzin->id_siswa, $tersimpan->first()->id_siswa);
        $this->assertSame(StatusPresensiRapat::Izin, $tersimpan->first()->status);
    }

    public function test_memilih_belum_dicatat_menghapus_baris_presensi_lama(): void
    {
        $rapat = $this->rapatDraft();
        $rapat->update(['status' => StatusRapat::Terbuka]);

        $siswa = $this->sekolah['siswa'][0];
        RapatPresensi::create([
            'id_rapat' => $rapat->id_rapat,
            'id_siswa' => $siswa->id_siswa,
            'status' => 'hadir',
            'dicatat_oleh' => $this->sekolah['sekretaris']->id_user,
        ]);

        $this->actingAs($this->sekolah['sekretaris'])
            ->patch(route('siswa.rapat.presensi', $rapat), ['presensi' => [
                ['id_siswa' => $siswa->id_siswa, 'status' => ''],
            ]])
            ->assertRedirect();

        $this->assertCount(0, $rapat->fresh()->presensi);
    }

    public function test_badge_status_rapat_memakai_warna_dari_enum(): void
    {
        $rapat = $this->rapatDraft();

        $html = $this->actingAs($this->sekolah['sekretaris'])
            ->get(route('siswa.rapat.show', $rapat))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('badge '.StatusRapat::Draft->warna(), $html);

        foreach (['gray', 'amber', 'blue', 'emerald', 'rose'] as $warna) {
            $this->assertStringContainsString('.badge.'.$warna, $html, "Palet '{$warna}' belum didefinisikan.");
        }
    }

    public function test_setiap_status_rapat_dan_presensi_punya_warna_berpalet(): void
    {
        $palet = ['gray', 'amber', 'blue', 'emerald', 'rose'];

        foreach (StatusRapat::cases() as $status) {
            $this->assertContains($status->warna(), $palet, "Warna {$status->value} di luar palet.");
        }

        foreach (StatusPresensiRapat::cases() as $status) {
            $this->assertContains($status->warna(), $palet, "Warna {$status->value} di luar palet.");
        }
    }

    private function rapatDraft(): Rapat
    {
        return Rapat::create([
            'id_kelas' => $this->sekolah['kelas']->id_kelas,
            'judul' => 'Rapat Uji',
            'tanggal' => '2026-12-10',
            'jenis' => 'kelas',
            'dibuat_oleh' => $this->sekolah['sekretaris']->id_user,
        ]);
    }

    private function siswaLuarKelas(): Siswa
    {
        $user = User::create([
            'username' => 'luar_kelas',
            'password_hash' => 'password',
            'role' => Role::Siswa,
            'is_active' => true,
        ]);

        return Siswa::create([
            'id_user' => $user->id_user,
            'nis' => '20269999',
            'nisn' => '00699999',
            'nama_siswa' => 'Siswa Luar Kelas',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
    }
}
