@extends('layouts.pemilihan')
@section('judul', 'Kelola Perangkat')
@section('isi')
@php

    $peranSaya = auth()->user()->role instanceof \App\Enums\Role
        ? auth()->user()->role->value
        : (string) auth()->user()->role;
    $sayaAdmin = $peranSaya === \App\Enums\Role::Admin->value;

    // Lebar kolom ditetapkan sama untuk kedua tabel (Kelas & Organisasi) supaya
    // tepi kolomnya sejajar saat tabel ditumpuk vertikal.
    $lebarKolom = ['28%', '34%', '16%', '22%'];
@endphp
<style>
    .tabel-sejajar{table-layout:fixed}
    .tabel-sejajar th,.tabel-sejajar td{overflow-wrap:anywhere}
    .tabel-sejajar th:last-child,.tabel-sejajar td:last-child{text-align:right}
    .tabel-sejajar td:last-child .btn{white-space:nowrap}
    .tabel-sejajar th:nth-child(3),.tabel-sejajar td:nth-child(3){white-space:nowrap}

    /* Di layar sempit tabel bergulir mendatar sendiri, bukan memotong tombol. */
    @media (max-width: 640px) {
        .kartu:has(.tabel-sejajar){overflow-x:auto;-webkit-overflow-scrolling:touch}
        .tabel-sejajar{min-width:560px}
    }
</style>

<h1>Kelola Perangkat</h1>
<p class="subjudul">
    @if ($sayaAdmin)
        Anda dapat mengelola semua kelas dan organisasi.
    @else
        Anda dapat mengelola kelas yang Anda bimbing dan organisasi yang Anda bina.
    @endif
</p>

<div class="kartu">
    <h2>Kelas</h2>

    @if ($kelas->isEmpty())
        <div class="kosong">
            Tidak ada kelas yang menjadi tanggung jawab Anda.
            @if (! $sayaAdmin)
                Hubungi admin untuk menetapkan Anda sebagai wali kelas.
            @endif
        </div>
    @else
        <table class="tabel-sejajar">
            <colgroup>
                @foreach ($lebarKolom as $lebar)
                    <col style="width: {{ $lebar }}">
                @endforeach
            </colgroup>
            <thead><tr><th>Kelas</th><th>Wali Kelas</th><th>Pengurus</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($kelas as $k)
                <tr>
                    <td><strong>{{ $k->nama_kelas }}</strong></td>
                    <td class="kecil">{{ $k->wali_kelas ?? '—' }}</td>
                    <td>{{ $k->jumlah_pengurus }}</td>
                    <td><a class="btn garis" href="{{ route('perangkat.kelola.kelas', $k->id_kelas) }}">Atur Pengurus</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="kartu">
    <h2>Organisasi</h2>

    @if ($organisasi->isEmpty())
        <div class="kosong">
            Tidak ada organisasi yang menjadi tanggung jawab Anda.
            @if (! $sayaAdmin)
                Hubungi admin untuk menetapkan Anda sebagai pembina.
            @endif
        </div>
    @else
        <table class="tabel-sejajar">
            <colgroup>
                @foreach ($lebarKolom as $lebar)
                    <col style="width: {{ $lebar }}">
                @endforeach
            </colgroup>
            <thead><tr><th>Organisasi</th><th>Pembina</th><th>Pengurus</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($organisasi as $o)
                <tr>
                    <td><strong>{{ $o->nama_organisasi }}</strong></td>
                    <td class="kecil">{{ $o->pembina ?? '—' }}</td>
                    <td>{{ $o->jumlah_pengurus }}</td>
                    <td><a class="btn garis" href="{{ route('perangkat.kelola.organisasi', $o->id_organisasi) }}">Atur Pengurus</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="kartu">
    <a class="btn garis" href="{{ route('perangkat.index') }}">Lihat Halaman Perangkat</a>
</div>
@endsection
