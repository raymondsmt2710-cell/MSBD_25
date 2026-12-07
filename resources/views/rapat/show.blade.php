@extends('layouts.dashboard')

@section('judul', $rapat->judul)

@section('nav')
    @include('partials.nav-utama')
@endsection

@section('isi')

<section>
    <div class="wrap">
        @if (session('success'))
            <div class="notif notif-sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="notif notif-gagal">{{ session('error') }}</div>
        @endif

        <div class="judul-bagian">
            <div class="kicker">Rapat {{ $rapat->jenis?->label() }}</div>
            <h2>{{ $rapat->judul }}</h2>
            <p>
                {{ $rapat->tanggal?->format('d M Y') }}
                <span class="pemisah">·</span> {{ $rapat->kelas?->nama_kelas }}
            </p>
        </div>

        <div class="kartu">
            <div class="data-grid">
                <div class="data-item">
                    <div class="kunci">Status</div>
                    <div class="nilai">
                        <span class="badge {{ $rapat->status?->warna() }}">{{ $rapat->status?->label() }}</span>
                    </div>
                </div>
                <div class="data-item">
                    <div class="kunci">Dibuat oleh</div>
                    <div class="nilai">{{ $rapat->pembuat?->username ?? '—' }}</div>
                </div>
                <div class="data-item">
                    <div class="kunci">Disahkan oleh</div>
                    <div class="nilai">
                        {{ $rapat->pengesah?->username ?? '—' }}
                        @if ($rapat->disahkan_pada)
                            <span class="kecil">({{ $rapat->disahkan_pada->format('d M Y H:i') }})</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="form-aksi" style="margin-top:16px">
                @can('rapat.kelola', $rapat->kelas)
                    @if ($rapat->status === \App\Enums\StatusRapat::Draft)
                        <form method="POST" action="{{ route('siswa.rapat.buka', $rapat) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn" type="submit">Buka rapat</button>
                        </form>
                    @endif
                    @if ($rapat->status === \App\Enums\StatusRapat::Terbuka)
                        <form method="POST" action="{{ route('siswa.rapat.tutup', $rapat) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn oranye" type="submit">Tutup rapat</button>
                        </form>
                    @endif
                @endcan

                @can('rapat.sahkan', $rapat)
                    @if ($rapat->status === \App\Enums\StatusRapat::Ditutup)
                        <form method="POST" action="{{ route('siswa.rapat.sahkan', $rapat) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn" type="submit">Sahkan rapat</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</section>

<section>
    <div class="wrap">
        <div class="judul-bagian">
            <div class="kicker">Presensi</div>
            <h2>Daftar Hadir</h2>
            <p>
                @if ($lihatSemua)
                    Kehadiran seluruh anggota kelas pada rapat ini.
                @else
                    Kehadiran Anda pada rapat ini.
                @endif
            </p>
        </div>

        <div class="kartu">
            @php $peta = $presensi->keyBy('id_siswa'); @endphp

            @if ($lihatSemua)
                <table class="tabel tabel-bertumpuk">
                    <thead>
                        <tr><th>No</th><th>Nama</th><th>Status</th><th>Keterangan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($siswaKelas as $i => $anggota)
                            @php $status = $peta->get($anggota->id_siswa); @endphp
                            <tr>
                                <td data-label="No">{{ $i + 1 }}</td>
                                <td data-label="Nama">{{ $anggota->siswa?->nama_siswa }}</td>
                                <td data-label="Status">
                                    @if ($status)
                                        <span class="badge {{ $status->status?->warna() }}">{{ $status->status?->label() }}</span>
                                    @else
                                        <span class="badge gray">Belum dicatat</span>
                                    @endif
                                </td>
                                <td data-label="Keterangan">{{ $status?->keterangan ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif ($presensi->isEmpty())
                <p class="kosong">Presensi Anda belum dicatat pada rapat ini.</p>
            @else
                <table class="tabel tabel-bertumpuk">
                    <thead>
                        <tr><th>Nama</th><th>Status</th><th>Keterangan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($presensi as $baris)
                            <tr>
                                <td data-label="Nama">{{ $baris->siswa?->nama_siswa }}</td>
                                <td data-label="Status">
                                    <span class="badge {{ $baris->status?->warna() }}">{{ $baris->status?->label() }}</span>
                                </td>
                                <td data-label="Keterangan">{{ $baris->keterangan ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</section>

@can('rapat.kelola', $rapat->kelas)
    @if (in_array($rapat->status, [\App\Enums\StatusRapat::Terbuka, \App\Enums\StatusRapat::Ditutup], true))
        <section>
            <div class="wrap">
                <div class="judul-bagian">
                    <div class="kicker">Kelola</div>
                    <h2>Catat Presensi</h2>
                    <p>Perubahan presensi ditolak setelah rapat disahkan.</p>
                </div>

                <div class="kartu">
                    <form method="POST" action="{{ route('siswa.rapat.presensi', $rapat) }}">
                        @csrf
                        @method('PATCH')

                        @foreach ($siswaKelas as $i => $anggota)
                            @php $status = $peta->get($anggota->id_siswa); @endphp
                            <div class="aksi-baris">
                                <div>
                                    <div class="aksi-jam">{{ $anggota->siswa?->nama_siswa }}</div>
                                    <div class="aksi-judul">NIS {{ $anggota->siswa?->nis }}</div>
                                </div>
                                <div class="aksi-tombol">
                                    <input type="hidden" name="presensi[{{ $i }}][id_siswa]" value="{{ $anggota->id_siswa }}">
                                    <select class="form-input" name="presensi[{{ $i }}][status]" style="width:auto">
                                        <option value="" @selected(! $status)>— Belum dicatat —</option>
                                        @foreach (\App\Enums\StatusPresensiRapat::cases() as $pilihan)
                                            <option value="{{ $pilihan->value }}"
                                                @selected($status && $status->status === $pilihan)>
                                                {{ $pilihan->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input class="form-input" name="presensi[{{ $i }}][keterangan]"
                                           value="{{ $status?->keterangan }}" placeholder="Keterangan (opsional)"
                                           maxlength="255" style="width:auto">
                                </div>
                            </div>
                        @endforeach

                        <div class="form-aksi" style="margin-top:16px">
                            <button class="btn" type="submit">Simpan presensi</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    @endif
@endcan

<section>
    <div class="wrap">
        <div class="judul-bagian">
            <div class="kicker">Notulen</div>
            <h2>Notulen Rapat</h2>
            <p>Ditulis oleh sekretaris, disahkan oleh ketua kelas.</p>
        </div>

        <div class="kartu">
            @if ($rapat->notulen)
                <div class="kosong" style="color:#1f2937">
                    {!! nl2br(e($rapat->notulen)) !!}
                </div>
            @else
                <p class="kosong">Notulen belum ditulis.</p>
            @endif

            @can('rapat.notulen', $rapat->kelas)
                @if ($rapat->status !== \App\Enums\StatusRapat::Disahkan)
                    <form method="POST" action="{{ route('siswa.rapat.notulen', $rapat) }}" style="margin-top:16px">
                        @csrf
                        @method('PATCH')

                        <div class="form-baris">
                            <label class="form-label" for="notulen">Tulis / perbarui notulen</label>
                            <textarea class="form-input" id="notulen" name="notulen" rows="8" required
                                      maxlength="20000">{{ old('notulen', $rapat->notulen) }}</textarea>
                            @error('notulen')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-aksi">
                            <button class="btn" type="submit">Simpan notulen</button>
                        </div>
                    </form>
                @endif
            @endcan
        </div>
    </div>
</section>

@endsection
