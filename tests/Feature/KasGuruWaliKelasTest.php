<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\MembuatSekolah;
use Tests\TestCase;

/**
 * Guru hanya boleh melihat keuangan kelas yang ia walikan.
 * Guru yang bukan wali kelas mana pun tidak mendapat menu Keuangan Kelas.
 */
class KasGuruWaliKelasTest extends TestCase
{
    use MembuatSekolah, RefreshDatabase;

    private array $sekolah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sekolah = $this->buatSekolah();
    }

    private function buatGuru(string $username, ?Kelas $waliKelas = null): User
    {
        $user = User::create([
            'username' => $username,
            'password_hash' => bcrypt('password'),
            'role' => Role::Guru,
            'is_active' => true,
        ]);

        $guru = Guru::create([
            'id_user' => $user->id_user,
            'nip' => '1987'.substr(md5($username), 0, 7),
            'nama_guru' => 'Guru '.$username,
            'jenis_kelamin' => 'L',
        ]);

        if ($waliKelas) {
            $waliKelas->update(['id_wali_kelas' => $guru->id_guru]);
        }

        return $user->fresh();
    }

    public function test_guru_wali_kelas_bisa_membuka_kas_kelasnya(): void
    {
        $guru = $this->buatGuru('wali', $this->sekolah['kelas']);

        $this->actingAs($guru)
            ->get(route('kas.index'))
            ->assertOk()
            ->assertSee('Keuangan Kelas');
    }

    public function test_guru_bukan_wali_kelas_ditolak_membuka_kas(): void
    {
        $guru = $this->buatGuru('bukanwali');

        $this->actingAs($guru)
            ->get(route('kas.index'))
            ->assertForbidden();
    }

    public function test_guru_wali_kelas_tidak_bisa_melihat_kas_kelas_lain(): void
    {
        $guru = $this->buatGuru('wali', $this->sekolah['kelas']);

        $this->actingAs($guru)
            ->get(route('kas.index', ['id_kelas' => $this->sekolah['kelasLain']->id_kelas]))
            ->assertOk()
            ->assertSee($this->sekolah['kelas']->nama_kelas)
            ->assertDontSee($this->sekolah['kelasLain']->nama_kelas);
    }

    public function test_guru_bukan_wali_tidak_melihat_menu_keuangan_kelas(): void
    {
        $guru = $this->buatGuru('bukanwali');

        $this->actingAs($guru)
            ->get(route('guru.beranda'))
            ->assertOk()
            ->assertDontSee('Keuangan Kelas');
    }

    public function test_guru_wali_kelas_melihat_menu_keuangan_kelas(): void
    {
        $guru = $this->buatGuru('wali', $this->sekolah['kelas']);

        $this->actingAs($guru)
            ->get(route('guru.beranda'))
            ->assertOk()
            ->assertSee('Keuangan Kelas');
    }

    public function test_guru_pengajar_bukan_wali_tetap_bisa_lihat_denah(): void
    {
        $guru = $this->buatGuru('pengajar');

        // Guru ini mengajar di kelas tersebut tetapi bukan wali kelasnya.
        $idGuru = (int) Guru::where('id_user', $guru->id_user)->value('id_guru');
        $idMapel = DB::table('mata_pelajaran')->insertGetId([
            'nama_mapel' => 'Matematika',
            'kode_mapel' => 'MTK',
        ]);

        DB::table('jadwal_pelajaran')->insert([
            'id_kelas' => $this->sekolah['kelas']->id_kelas,
            'id_mapel' => $idMapel,
            'id_guru' => $idGuru,
            'semester' => 'ganjil',
            'hari' => 'senin',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:30:00',
        ]);

        // Denah tetap boleh dilihat guru pengajar (tidak ikut dibatasi).
        $this->actingAs($guru)
            ->get(route('denah.index'))
            ->assertOk();

        // Tetapi kas tetap ditolak karena ia bukan wali kelas.
        $this->actingAs($guru)
            ->get(route('kas.index'))
            ->assertForbidden();
    }
}
