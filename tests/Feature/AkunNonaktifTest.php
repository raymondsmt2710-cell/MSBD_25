<?php

namespace Tests\Feature;

use App\Http\Middleware\DBDynamicConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AkunNonaktifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(DBDynamicConnection::class);
    }

    private function pengguna(string $role): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => 'uji_aktif_'.$role,
            'password_hash' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);

        return User::find($id);
    }


    private function loginSebagai(string $username): void
    {
        $this->post('/login', [
            'username' => $username,
            'password' => 'password',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    private function nonaktifkan(User $user): void
    {
        DB::table('users')->where('id_user', $user->id_user)->update(['is_active' => false]);







        Auth::forgetGuards();
    }

    public function test_session_lama_akun_nonaktif_ditolak_dan_dilogout(): void
    {
        $user = $this->pengguna('siswa');


        $this->loginSebagai($user->username);


        $this->nonaktifkan($user);

        $this->get('/siswa/beranda/presensi')->assertRedirect(route('login'));


        $this->assertGuest('web');
    }

    public function test_akun_nonaktif_tidak_bisa_akses_halaman_berperan(): void
    {
        $user = $this->pengguna('orang_tua');

        $this->loginSebagai($user->username);
        $this->nonaktifkan($user);

        $this->get('/ortu')->assertRedirect(route('login'));
    }


    /**
     * Akun nonaktif tidak boleh dilaporkan sebagai "password salah".
     * Pesannya harus menyebut akun dinonaktifkan agar pengguna tidak
     * mencoba menebak sandi berulang kali.
     */
    public function test_login_akun_nonaktif_memberi_pesan_akun_dinonaktifkan(): void
    {
        $user = $this->pengguna('siswa');
        $this->nonaktifkan($user);

        $respons = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ]);

        $respons->assertRedirect('/login');
        $respons->assertSessionHasErrors(['username' => 'Akun Anda sudah dinonaktifkan. Hubungi administrator.']);
        $this->assertGuest('web');
    }

    /**
     * Sandi yang salah pada akun nonaktif tetap harus memakai pesan umum,
     * supaya status akun tidak bocor kepada orang yang tidak tahu sandinya.
     */
    public function test_login_akun_nonaktif_dengan_sandi_salah_tetap_pesan_umum(): void
    {
        $user = $this->pengguna('siswa');
        $this->nonaktifkan($user);

        $respons = $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'sandi-keliru',
        ]);

        $respons->assertRedirect('/login');
        $respons->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        $this->assertGuest('web');
    }

    /**
     * Username yang tidak terdaftar tidak boleh membocorkan apa pun.
     */
    public function test_login_username_tidak_terdaftar_memakai_pesan_umum(): void
    {
        $respons = $this->from('/login')->post('/login', [
            'username' => 'tidak_ada_sama_sekali',
            'password' => 'password',
        ]);

        $respons->assertRedirect('/login');
        $respons->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        $this->assertGuest('web');
    }

    public function test_akun_aktif_tetap_bisa_akses(): void
    {
        $user = $this->pengguna('siswa');

        $this->loginSebagai($user->username);


        $respons = $this->get('/siswa/beranda/presensi');
        $this->assertNotSame(route('login'), $respons->headers->get('Location'));

        $this->assertAuthenticatedAs($user->fresh());
    }
}
