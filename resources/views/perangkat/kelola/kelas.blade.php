@extends('layouts.pemilihan')
@section('judul', 'Atur Pengurus '.$kelas->nama_kelas)
@section('isi')
<style>
    .tabel-cabut{width:100%;border-collapse:collapse}
    .tabel-cabut th,.tabel-cabut td{padding:9px 8px;border-bottom:1px solid #f1f2f4;text-align:left;font-size:13px;vertical-align:middle}
    .tabel-cabut th{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;font-weight:700}
    .tabel-cabut tr:last-child td{border-bottom:0}
    .tabel-cabut .aksi-baris{display:flex;gap:6px;flex-wrap:wrap}
    .tabel-cabut form{display:inline}
</style>
<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
    <div>
        <h1>Atur Pengurus — {{ $kelas->nama_kelas }}</h1>
        <p class="subjudul">Wali kelas: <strong>{{ $kelas->wali_kelas ?? '—' }}</strong></p>
    </div>
    <a class="btn garis" href="{{ route('perangkat.kelola.index') }}">← Kembali</a>
</div>

@if ($siswa->isEmpty())
    <div class="err">Kelas ini belum punya anggota. Tambahkan siswa ke kelas terlebih dahulu.</div>
@endif

<div class="kartu">
    <h2>Susunan Pengurus</h2>
    <p class="kecil" style="margin:-6px 0 16px">
        Kosongkan pilihan untuk mengosongkan jabatan. Satu siswa hanya boleh memegang satu jabatan.
    </p>

    <form method="POST" action="{{ route('perangkat.kelola.kelas.simpan', $kelas->id_kelas) }}" id="form-simpan-pengurus">
        @csrf

        @foreach ($jabatan as $j)
            <div style="margin-bottom:14px">
                <label for="jabatan-{{ $j->id_jabatan }}">
                    {{ $j->nama_jabatan }}
                    @if ($j->kuota > 1)<span class="kecil">(kuota {{ $j->kuota }})</span>@endif
                </label>

                <select id="jabatan-{{ $j->id_jabatan }}" name="pengurus[{{ $j->id_jabatan }}]">
                    <option value="">— belum diisi —</option>
                    @foreach ($pilihan[$j->id_jabatan] ?? [] as $s)
                        <option value="{{ $s->id_siswa }}"
                            @selected((int) old('pengurus.'.$j->id_jabatan, $terpilih[$j->id_jabatan] ?? 0) === (int) $s->id_siswa)>
                            {{ $s->nama_siswa }} ({{ $s->nis }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endforeach

        <div class="aksi-baris" style="margin-top:18px">
            <button class="btn" type="submit" @disabled($siswa->isEmpty())>Simpan Pengurus</button>
            <a class="btn garis" href="{{ route('perangkat.kelas', $kelas->id_kelas) }}">Lihat Hasil</a>
        </div>
    </form>
</div>

{{-- Form cabut sengaja diletakkan di luar form simpan: <form> bersarang tidak
     sah dan membuat tombol Cabut ikut mengirim form simpan. --}}
<div class="kartu">
    <h2>Cabut Jabatan</h2>
    <p class="kecil" style="margin:-6px 0 14px">
        Mencabut jabatan tidak mengubah jabatan lain. Perubahan pada pilihan di atas
        baru tersimpan setelah menekan Simpan Pengurus.
    </p>

    @php $adaPengurus = $pemegang->flatten(1)->isNotEmpty(); @endphp

    @if (! $adaPengurus)
        <div class="kosong">Belum ada pengurus yang bisa dicabut.</div>
    @else
        <table class="tabel-cabut">
            <thead>
                <tr><th>Jabatan</th><th>Pemegang</th><th></th></tr>
            </thead>
            <tbody>
            @foreach ($jabatan as $j)
                @php $dipegang = $pemegang[$j->id_jabatan] ?? collect(); @endphp
                @continue($dipegang->isEmpty())

                <tr>
                    <td><strong>{{ $j->nama_jabatan }}</strong></td>
                    <td>
                        @foreach ($dipegang as $p)
                            <div>{{ $p->nama_siswa }} <span class="kecil">{{ $p->nis }}</span></div>
                        @endforeach
                    </td>
                    <td style="text-align:right">
                        <div class="aksi-baris" style="justify-content:flex-end">
                            @foreach ($dipegang as $p)
                                <form method="POST"
                                      action="{{ route('perangkat.kelola.kelas.cabut', ['id' => $kelas->id_kelas, 'idPengurus' => $p->id_pengurus_kelas]) }}"
                                      data-konfirmasi="Cabut jabatan {{ $j->nama_jabatan }} dari {{ $p->nama_siswa }}?">
                                    @csrf @method('DELETE')
                                    <button class="btn merah" type="submit">Cabut</button>
                                </form>
                            @endforeach
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
