@extends('layouts.dash')
@section('isi')
@php
  $nilai = fn (string $k, string $def = '') => is_scalar($v = old($k, $warga[$k] ?? $def)) ? (string) $v : $def;
  $rtDefault = $u['role'] === 'rt' ? ($u['rt'] ?? '') : $nilai('rt');
  $rwDefault = $u['rw'] ?? '';
@endphp
<div class="mx-auto max-w-3xl">
  <a href="{{ url($warga ? 'rtrw/warga/detail?id=' . $warga['id'] : 'rtrw/warga') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Kembali</a>
  <h1 class="mt-2 text-2xl font-extrabold text-biru-950">{{ $warga ? 'Perbarui Data Warga' : 'Tambah Data Warga Baru' }}</h1>
  <p class="mt-1 text-sm text-slate-600">Isi data identitas sesuai KTP dan Kartu Keluarga. Warga tidak wajib memiliki email untuk dibantu mengajukan surat.</p>

  <form method="post" action="{{ url('rtrw/warga/form') }}" class="mt-6 space-y-6" data-form novalidate>
    @csrf
    @if ($warga)<input type="hidden" name="id" value="{{ $warga['id'] }}">@endif
    @if ($lanjutAjukan)<input type="hidden" name="lanjut_ajukan" value="{{ $lanjutAjukan }}">@endif

    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Identitas Warga</h2>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="{{ KELAS_LABEL }}" for="nama">Nama lengkap <span class="text-red-500">*</span></label>
          <input id="nama" name="nama" required maxlength="100" value="{{ $nilai('nama') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="nik">NIK <span class="text-red-500">*</span></label>
          <input id="nik" name="nik" required inputmode="numeric" maxlength="16" data-nik value="{{ $nilai('nik') }}" class="{{ KELAS_INPUT }} tracking-wider">
          <p class="mt-1 text-xs text-slate-500" data-nik-info>0/16 digit</p>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="no_kk">Nomor KK <span class="text-xs font-normal text-slate-400">(16 digit, opsional)</span></label>
          <input id="no_kk" name="no_kk" inputmode="numeric" maxlength="16" value="{{ $nilai('no_kk') }}" class="{{ KELAS_INPUT }} tracking-wider">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="tempat_lahir">Tempat lahir <span class="text-red-500">*</span></label>
          <input id="tempat_lahir" name="tempat_lahir" required maxlength="60" value="{{ $nilai('tempat_lahir') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="tanggal_lahir">Tanggal lahir <span class="text-red-500">*</span></label>
          <input type="date" id="tanggal_lahir" name="tanggal_lahir" required max="{{ date('Y-m-d') }}" value="{{ $nilai('tanggal_lahir') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="jenis_kelamin">Jenis kelamin <span class="text-red-500">*</span></label>
          <select id="jenis_kelamin" name="jenis_kelamin" required class="{{ KELAS_INPUT }}">{!! pilihan(PILIHAN_KELAMIN, $nilai('jenis_kelamin')) !!}</select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="agama">Agama <span class="text-red-500">*</span></label>
          <select id="agama" name="agama" required class="{{ KELAS_INPUT }}">{!! pilihan(PILIHAN_AGAMA, $nilai('agama')) !!}</select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="status_kawin">Status perkawinan <span class="text-red-500">*</span></label>
          <select id="status_kawin" name="status_kawin" required class="{{ KELAS_INPUT }}">{!! pilihan(PILIHAN_STATUS_KAWIN, $nilai('status_kawin')) !!}</select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="pekerjaan">Pekerjaan <span class="text-red-500">*</span></label>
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
        <div>
          <label class="{{ KELAS_LABEL }}" for="no_hp">Nomor HP/WhatsApp <span class="text-xs font-normal text-slate-400">(opsional)</span></label>
          <input id="no_hp" name="no_hp" maxlength="20" inputmode="tel" placeholder="08xxxxxxxxxx" value="{{ $nilai('no_hp') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div class="sm:col-span-2">
          <label class="{{ KELAS_LABEL }}" for="email">Email <span class="text-xs font-normal text-slate-400">(opsional — kosongkan jika warga tidak memiliki email)</span></label>
          <input id="email" type="email" name="email" maxlength="150" value="{{ $nilai('email') }}" {{ !empty($warga['email']) ? 'readonly' : '' }} class="{{ KELAS_INPUT }} {{ !empty($warga['email']) ? 'bg-slate-50 text-slate-500' : '' }}">
        </div>
      </div>
    </section>

    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Alamat <span class="text-sm font-normal text-slate-500">(sesuai wilayah tugas)</span></h2>
      <div class="mt-4 grid gap-4 sm:grid-cols-4">
        <div class="sm:col-span-2">
          <label class="{{ KELAS_LABEL }}" for="alamat">Jalan / dusun / nomor rumah <span class="text-red-500">*</span></label>
          <input id="alamat" name="alamat" required maxlength="255" value="{{ $nilai('alamat') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="rt">RT <span class="text-red-500">*</span></label>
          <input id="rt" name="rt" required inputmode="numeric" maxlength="3" value="{{ $rtDefault }}" {{ $u['role'] === 'rt' ? 'readonly' : '' }} class="{{ KELAS_INPUT }} {{ $u['role'] === 'rt' ? 'bg-slate-50 text-slate-500' : '' }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="rw">RW <span class="text-red-500">*</span></label>
          <input id="rw" name="rw" required inputmode="numeric" maxlength="3" value="{{ $rwDefault }}" readonly class="{{ KELAS_INPUT }} bg-slate-50 text-slate-500">
        </div>
        <p class="text-xs text-slate-500 sm:col-span-4">Kelurahan: {{ kel('nama') }}, {{ kel('wilayah') }}</p>
      </div>
    </section>

    <div class="flex flex-wrap items-center gap-3">
      <button data-submit class="{{ KELAS_TOMBOL }}">{{ $lanjutAjukan ? 'Simpan & Lanjut Ajukan Surat' : ($warga ? 'Simpan Perubahan' : 'Simpan Data Warga') }}</button>
    </div>
  </form>
</div>
@endsection
