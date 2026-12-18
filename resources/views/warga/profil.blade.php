@extends('layouts.dash')
@section('isi')
@php
  // Nilai yang ditampilkan: input terakhir (kalau ada galat) atau data tersimpan
  $nilai = fn (string $k) => is_scalar($v = old($k, $p[$k] ?? '')) ? (string) $v : '';
@endphp
<div class="mx-auto max-w-3xl">
  <h1 class="text-2xl font-extrabold text-biru-950">Profil saya</h1>
  <p class="mt-1 text-sm text-slate-600">Data ini dipakai otomatis di setiap surat. Isi sesuai KTP dan Kartu Keluarga.</p>

  @if ($kurang)
    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
      <b>Lengkapi profil dulu sebelum mengajukan surat.</b> Yang belum diisi: {{ implode(', ', $kurang) }}.
    </div>
  @endif

  <form method="post" action="{{ url('warga/profil') }}" class="mt-6 space-y-6" data-form novalidate>
    @csrf
    <input type="hidden" name="lanjut" value="{{ $lanjut }}">

    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Identitas</h2>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="{{ KELAS_LABEL }}" for="nama">Nama lengkap <span class="font-normal text-slate-400">(sesuai KTP)</span></label>
          <input id="nama" name="nama" required maxlength="100" value="{{ $nilai('nama') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="nik">NIK</label>
          <input id="nik" name="nik" required inputmode="numeric" maxlength="16" data-nik value="{{ $nilai('nik') }}" class="{{ KELAS_INPUT }} tracking-wider">
          <p class="mt-1 text-xs text-slate-500" data-nik-info>0/16 digit</p>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="no_kk">Nomor KK</label>
          <input id="no_kk" name="no_kk" required inputmode="numeric" maxlength="16" value="{{ $nilai('no_kk') }}" class="{{ KELAS_INPUT }} tracking-wider">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="no_hp">Nomor HP/WhatsApp</label>
          <input id="no_hp" name="no_hp" required maxlength="20" inputmode="tel" placeholder="08xxxxxxxxxx" value="{{ $nilai('no_hp') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="tempat_lahir">Tempat lahir</label>
          <input id="tempat_lahir" name="tempat_lahir" required maxlength="60" value="{{ $nilai('tempat_lahir') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="tanggal_lahir">Tanggal lahir</label>
          <input type="date" id="tanggal_lahir" name="tanggal_lahir" required max="{{ date('Y-m-d') }}" value="{{ $nilai('tanggal_lahir') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="jenis_kelamin">Jenis kelamin</label>
          <select id="jenis_kelamin" name="jenis_kelamin" required class="{{ KELAS_INPUT }}">{!! pilihan(PILIHAN_KELAMIN, $nilai('jenis_kelamin')) !!}</select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="agama">Agama</label>
          <select id="agama" name="agama" required class="{{ KELAS_INPUT }}">{!! pilihan(PILIHAN_AGAMA, $nilai('agama')) !!}</select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="status_kawin">Status perkawinan</label>
          <select id="status_kawin" name="status_kawin" required class="{{ KELAS_INPUT }}">{!! pilihan(PILIHAN_STATUS_KAWIN, $nilai('status_kawin')) !!}</select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="pekerjaan">Pekerjaan</label>
          <input id="pekerjaan" name="pekerjaan" required maxlength="60" list="daftar-pekerjaan" value="{{ $nilai('pekerjaan') }}" class="{{ KELAS_INPUT }}">
          <datalist id="daftar-pekerjaan">
            @foreach (PILIHAN_PEKERJAAN as $pk)
              <option value="{{ $pk }}">
            @endforeach
          </datalist>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="kewarganegaraan">Kewarganegaraan</label>
          <select id="kewarganegaraan" name="kewarganegaraan" class="{{ KELAS_INPUT }}">
            <option value="WNI" {{ $nilai('kewarganegaraan') !== 'WNA' ? 'selected' : '' }}>WNI</option>
            <option value="WNA" {{ $nilai('kewarganegaraan') === 'WNA' ? 'selected' : '' }}>WNA</option>
          </select>
        </div>
      </div>
    </section>

    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Alamat <span class="text-sm font-normal text-slate-500">(sesuai Kartu Keluarga)</span></h2>
      <div class="mt-4 grid gap-4 sm:grid-cols-4">
        <div class="sm:col-span-2">
          <label class="{{ KELAS_LABEL }}" for="alamat">Jalan / dusun / nomor rumah</label>
          <input id="alamat" name="alamat" required maxlength="255" value="{{ $nilai('alamat') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="rt">RT</label>
          <input id="rt" name="rt" required inputmode="numeric" maxlength="3" value="{{ $nilai('rt') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="rw">RW</label>
          <input id="rw" name="rw" required inputmode="numeric" maxlength="3" value="{{ $nilai('rw') }}" class="{{ KELAS_INPUT }}">
        </div>
        <p class="text-xs text-slate-500 sm:col-span-4">Kelurahan: {{ kel('nama') }}, {{ kel('wilayah') }}</p>
      </div>
    </section>

    <div class="flex flex-wrap items-center gap-3">
      <button data-submit class="{{ KELAS_TOMBOL }}">{{ $lanjut ? 'Simpan & lanjut mengajukan' : 'Simpan profil' }}</button>
      <span class="text-xs text-slate-500">Email akun: {{ $p['email'] }}</span>
    </div>
  </form>
</div>
@endsection
