<?php

namespace Tests\Feature;

use App\Enums\Role;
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
            ->patch(route('siswa.rapat.presensi', $rapat), ['presensi' => [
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
