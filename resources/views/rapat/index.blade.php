@extends('layouts.dashboard')

@section('judul', 'Rapat Kelas')

@section('nav')
    @include('partials.nav-utama')
@endsection

@section('isi')

<div class="hero">
    <div class="hero-inner">
        <div class="lencana">
            <span class="dot"></span>
            Rapat
        </div>
        <h1>Rapat Kelas</h1>
        <p>Agenda, presensi, dan notulen rapat kelas tempat Anda terdaftar.</p>
    </div>
</div>

<section>
    <div class="wrap">
        @if (session('success'))
            <div class="notif notif-sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="notif notif-gagal">{{ session('error') }}</div>
        @endif

        <div class="judul-bagian">
            <div class="kicker">Daftar</div>
            <h2>Rapat Terjadwal</h2>
            <p>Rapat yang dapat Anda akses pada kelas Anda.</p>
        </div>

        <div class="kartu">
            @if ($rapat->isEmpty())
                <p class="kosong">Belum ada rapat yang tercatat.</p>
            @else
                <table class="tabel tabel-bertumpuk">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Judul</th>
                            <th>Kelas</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rapat as $r)
                            <tr>
                                <td data-label="Tanggal">{{ $r->tanggal?->format('d M Y') }}</td>
                                <td data-label="Judul"><strong>{{ $r->judul }}</strong></td>
                                <td data-label="Kelas">{{ $r->kelas?->nama_kelas }}</td>
                                <td data-label="Jenis">{{ $r->jenis?->label() }}</td>
                                <td data-label="Status">
                                    <span class="badge {{ $r->status?->warna() }}">{{ $r->status?->label() }}</span>
                                </td>
                                <td data-label="Aksi">
                                    <a class="btn garis" href="{{ route('siswa.rapat.show', $r) }}">Lihat</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</section>

@if ($kelasBoleh->isNotEmpty())
    <section>
        <div class="wrap">
            <div class="judul-bagian">
                <div class="kicker">Kelola</div>
                <h2>Buat Rapat</h2>
                <p>Rapat baru tersimpan sebagai draf dan dapat dibuka saat agenda siap.</p>
            </div>

            <div class="kartu">
                <form method="POST" action="{{ route('siswa.rapat.store') }}">
                    @csrf
                    <div class="form-baris">
                        <label class="form-label" for="id_kelas">Kelas</label>
                        <select class="form-input" id="id_kelas" name="id_kelas" required>
                            @foreach ($kelasBoleh as $k)
                                <option value="{{ $k->id_kelas }}">{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-baris">
                        <label class="form-label" for="judul">Judul rapat</label>
                        <input class="form-input @error('judul') form-input-salah @enderror"
                               id="judul" name="judul" value="{{ old('judul') }}"
                               maxlength="150" required>
                        @error('judul')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-baris">
                        <label class="form-label" for="tanggal">Tanggal</label>
                        <input class="form-input" type="date" id="tanggal" name="tanggal"
                               value="{{ old('tanggal', now()->toDateString()) }}" required>
                        @error('tanggal')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-baris">
                        <label class="form-label" for="jenis">Jenis</label>
                        <select class="form-input" id="jenis" name="jenis" required>
                            @foreach (\App\Enums\JenisRapat::cases() as $jenis)
                                <option value="{{ $jenis->value }}">{{ $jenis->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-aksi">
                        <button class="btn" type="submit">Simpan rapat</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endif

@endsection
