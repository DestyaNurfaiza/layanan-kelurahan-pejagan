@extends('layouts.auth')
@section('isi')
@php $kelasInput = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-biru-500 focus:ring-4 focus:ring-biru-100'; @endphp
<h1 class="text-2xl font-extrabold text-biru-950">Daftar akun warga</h1>
<p class="mt-1 text-sm text-slate-600">Cukup sekali. Data ini otomatis terisi di setiap pengajuan surat.</p>

@if ($googleAktif)
  <a href="{{ url('google-login') }}" class="mt-6 flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
    @include('partials.ikon_google')
    Daftar dengan Google
  </a>
  <div class="my-6 flex items-center gap-3 text-xs text-slate-400"><span class="h-px flex-1 bg-slate-200"></span> atau isi formulir <span class="h-px flex-1 bg-slate-200"></span></div>
@endif

<form method="post" action="{{ url('daftar') }}" class="mt-6 space-y-4" data-form novalidate>
  @csrf
  <div>
    <label for="nama" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama lengkap <span class="font-normal text-slate-400">(sesuai KTP)</span></label>
    <input id="nama" name="nama" required maxlength="100" autocomplete="name" value="{{ old('nama') }}" class="{{ $kelasInput }}">
  </div>
  <div>
    <label for="nik" class="mb-1.5 block text-sm font-semibold text-slate-700">NIK</label>
    <input id="nik" name="nik" required inputmode="numeric" maxlength="16" data-nik value="{{ old('nik') }}" placeholder="16 digit angka" class="{{ $kelasInput }} tracking-wider">
    <p class="mt-1 text-xs text-slate-500" data-nik-info>0/16 digit</p>
  </div>
  <div>
    <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
    <input id="email" name="email" type="email" required maxlength="150" autocomplete="email" value="{{ old('email') }}" placeholder="nama@email.com" class="{{ $kelasInput }}">
  </div>
  @include('partials.field_password', ['namaField' => 'password', 'labelField' => 'Kata sandi', 'autocomplete' => 'new-password', 'meter' => true])
  @include('partials.field_password', ['namaField' => 'password_confirm', 'labelField' => 'Ulangi kata sandi', 'autocomplete' => 'new-password', 'meter' => false])
  <label class="flex items-start gap-3 text-sm text-slate-600">
    <input type="checkbox" name="setuju" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-biru-600">
    <span>Saya setuju data saya dipakai kelurahan hanya untuk keperluan layanan surat.</span>
  </label>
  <button type="submit" data-submit class="w-full rounded-xl bg-biru-600 px-4 py-3 text-sm font-semibold text-white shadow-lembut hover:bg-biru-700 disabled:opacity-60">Daftar</button>
</form>

<p class="mt-6 text-center text-sm text-slate-600">Sudah punya akun? <a href="{{ url('login') }}" class="font-semibold text-biru-700 hover:underline">Masuk</a></p>
@endsection
