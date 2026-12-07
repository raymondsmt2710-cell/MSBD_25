<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($kredensial + ['is_active' => true])) {
            $request->session()->regenerate();

            DB::table('users')->where('id_user', Auth::id())->update(['last_login' => now()]);

            return redirect()->intended($this->beranda(Auth::user()->role));
        }

        // Pembatasan is_active pada Auth::attempt membuat akun nonaktif gagal
        // login dengan pesan yang sama seperti sandi salah. Akibatnya pengguna
        // (dan panitia demo) mengira sandinya keliru padahal akunnya hanya
        // dinonaktifkan. Periksa kasus itu secara terpisah agar pesannya jujur,
        // tanpa membocorkan apakah sebuah username terdaftar atau tidak:
        // pesan khusus ini hanya muncul bila sandi yang dikirim benar-benar cocok.
        if ($this->akunNonaktif($kredensial)) {
            return back()
                ->withErrors(['username' => 'Akun Anda sudah dinonaktifkan. Hubungi administrator.'])
                ->onlyInput('username');
        }

        return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Menentukan apakah kredensial cocok dengan akun yang dinonaktifkan.
     *
     * @param  array{username: string, password: string}  $kredensial
     */
    private function akunNonaktif(array $kredensial): bool
    {
        $user = User::where('username', $kredensial['username'])->first();

        return $user !== null
            && ! $user->is_active
            && Hash::check($kredensial['password'], $user->password_hash);
    }

    private function beranda(Role|string $role): string
    {
        $role = $role instanceof Role ? $role : Role::tryFrom($role);

        return match ($role) {
            Role::Admin => route('admin.dashboard'),
            Role::Guru => route('guru.beranda'),
            Role::Siswa, Role::BendaharaKas => route('siswa.beranda'),
            Role::OrangTua => route('ortu.index'),
            default => route('beranda'),
        };
    }
}
