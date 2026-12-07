<?php

namespace App\Http\Controllers;

use App\Enums\JenisRapat;
use App\Enums\StatusPresensiRapat;
use App\Enums\StatusRapat;
use App\Models\Kelas;
use App\Models\Rapat;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RapatController extends Controller
{
    public function index()
    {
        $user = request()->user();
        $akses = app(Akses::class);
        $daftarKelas = $akses->daftarKelas($user);

        $rapat = Rapat::query()
            ->with('kelas')
            ->whereIn('id_kelas', $daftarKelas->pluck('id_kelas'))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_rapat')
            ->get();

        $kelasBoleh = $daftarKelas
            ->filter(fn (Kelas $kelas) => $akses->bisaKelolaRapat($user, $kelas))
            ->values();

        return view('rapat.index', compact('rapat', 'kelasBoleh'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'judul' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', Rule::in(JenisRapat::values())],
        ]);

        $kelas = Kelas::findOrFail($data['id_kelas']);
        $this->authorize('rapat.kelola', $kelas);

        Rapat::create($data + [
            'status' => StatusRapat::Draft,
            'dibuat_oleh' => $request->user()->id_user,
        ]);

        return redirect()->route('siswa.rapat.index')->with('success', 'Rapat dibuat.');
    }

    public function show(Rapat $rapat)
    {
        $this->authorize('rapat.lihat', $rapat);

        $user = request()->user();
        $rapat->load(['kelas', 'pembuat', 'pengesah']);

        $lihatSemua = ! $user->role->siswaSeperti()
            || app(Akses::class)->bisaKelolaRapat($user, $rapat->kelas);

        $presensi = $rapat->presensi()
            ->with('siswa')
            ->when(! $lihatSemua, fn ($query) => $query->where('id_siswa', $user->siswa?->id_siswa))
            ->get();

        $siswaKelas = $rapat->kelas->anggotaKelas()
            ->with('siswa')
            ->orderBy('no_absen')
            ->get();

        return view('rapat.show', compact('rapat', 'presensi', 'siswaKelas', 'lihatSemua'));
    }

    public function buka(Rapat $rapat)
    {
        $this->authorize('rapat.kelola', $rapat->kelas);

        abort_unless($rapat->status === StatusRapat::Draft, 422, 'Hanya rapat draf yang dapat dibuka.');

        $rapat->update(['status' => StatusRapat::Terbuka]);

        return back()->with('success', 'Rapat dibuka.');
    }

    public function presensi(Request $request, Rapat $rapat)
    {
        $this->authorize('rapat.kelola', $rapat->kelas);

        abort_if($rapat->status === StatusRapat::Disahkan, 422, 'Presensi rapat yang sudah disahkan tidak dapat diubah.');
        abort_unless(
            in_array($rapat->status, [StatusRapat::Terbuka, StatusRapat::Ditutup], true),
            422,
            'Presensi hanya dapat diubah saat rapat terbuka atau ditutup.'
        );

        $data = $request->validate([
            'presensi' => ['array'],
            'presensi.*.id_siswa' => ['required', 'integer', 'exists:siswa,id_siswa'],
            'presensi.*.status' => ['nullable', Rule::in(StatusPresensiRapat::values())],
            'presensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $idAnggota = $rapat->kelas->anggotaKelas()->pluck('id_siswa');
        $idDikirim = collect($data['presensi'] ?? [])->pluck('id_siswa');
        $idLuar = $idDikirim->diff($idAnggota);

        abort_if($idLuar->isNotEmpty(), 422, 'Siswa tersebut bukan anggota kelas rapat ini.');

        DB::transaction(function () use ($data, $rapat, $request) {
            foreach ($data['presensi'] ?? [] as $baris) {
                // Status kosong berarti "belum dicatat": hapus baris lama agar
                // menyimpan form tanpa memilih status tidak menandai hadir semua.
                if (blank($baris['status'] ?? null)) {
                    $rapat->presensi()->where('id_siswa', $baris['id_siswa'])->delete();

                    continue;
                }

                $rapat->presensi()->updateOrCreate(
                    ['id_siswa' => $baris['id_siswa']],
                    [
                        'status' => $baris['status'],
                        'keterangan' => $baris['keterangan'] ?? null,
                        'dicatat_oleh' => $request->user()->id_user,
                    ]
                );
            }
        });

        return back()->with('success', 'Presensi disimpan.');
    }

    public function notulen(Request $request, Rapat $rapat)
    {
        $this->authorize('rapat.notulen', $rapat->kelas);

        abort_if($rapat->status === StatusRapat::Disahkan, 422, 'Notulen rapat yang sudah disahkan tidak dapat diubah.');

        $request->validate([
            'notulen' => ['required', 'string', 'max:20000'],
        ]);

        $rapat->update(['notulen' => $request->string('notulen')->toString()]);

        return back()->with('success', 'Notulen disimpan.');
    }

    public function tutup(Rapat $rapat)
    {
        $this->authorize('rapat.kelola', $rapat->kelas);

        abort_unless($rapat->status === StatusRapat::Terbuka, 422, 'Hanya rapat terbuka yang dapat ditutup.');
        abort_if(blank($rapat->notulen), 422, 'Notulen wajib diisi sebelum rapat ditutup.');

        $rapat->update(['status' => StatusRapat::Ditutup]);

        return back()->with('success', 'Rapat ditutup.');
    }

    public function sahkan(Request $request, Rapat $rapat)
    {
        $this->authorize('rapat.sahkan', $rapat);

        abort_unless($rapat->status === StatusRapat::Ditutup, 422, 'Hanya rapat yang sudah ditutup dapat disahkan.');

        $rapat->update([
            'status' => StatusRapat::Disahkan,
            'disahkan_oleh' => $request->user()->id_user,
            'disahkan_pada' => now(),
        ]);

        return back()->with('success', 'Rapat disahkan dan dikunci.');
    }
}
