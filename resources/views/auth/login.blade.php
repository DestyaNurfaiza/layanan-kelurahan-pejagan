@extends('layouts.auth')
@section('isi')
<h1 class="text-xl font-bold text-biru-950">Masuk ke akun {{ kel('nama') }}</h1>
<p class="mt-1 text-sm text-slate-500">Pilih jenis akun, lalu masukkan email dan kata sandi.</p>

<!-- Tab peran (garis bawah biru pada tab yang aktif) -->
<div class="mt-6 flex gap-8 border-b border-slate-200 text-sm font-semibold" role="tablist" data-tabs>
  <button type="button" role="tab" data-tab="warga" aria-selected="{{ $peran === 'warga' ? 'true' : 'false' }}"
          class="-mb-px border-b-2 border-transparent pb-3 text-slate-500 transition hover:text-biru-700 aria-selected:border-biru-600 aria-selected:text-biru-800">Masuk Warga</button>
  <button type="button" role="tab" data-tab="pegawai" aria-selected="{{ $peran === 'pegawai' ? 'true' : 'false' }}"
          class="-mb-px border-b-2 border-transparent pb-3 text-slate-500 transition hover:text-biru-700 aria-selected:border-biru-600 aria-selected:text-biru-800">Masuk Pegawai / RT / RW</button>
</div>

<!-- Masuk dengan Google: khusus warga -->
<div class="mt-6 {{ $peran === 'pegawai' ? 'hidden' : '' }}" data-hanya="warga">
  @if ($googleAktif)
    <a href="{{ url('google-login') }}" class="flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
  @else
    <button type="button" disabled title="Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env" class="flex w-full cursor-not-allowed items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-400">
  @endif
      @include('partials.ikon_google')
      Masuk dengan Google
  {!! $googleAktif ? '</a>' : '</button>' !!}
  @if (!$googleAktif && config('app.debug'))
    <p class="mt-2 text-center text-xs text-amber-700">Login Google belum aktif. Isi GOOGLE_CLIENT_ID &amp; GOOGLE_CLIENT_SECRET di file .env.</p>
  @endif

  <div class="my-6 flex items-center gap-3 text-xs text-slate-400">
    <span class="h-px flex-1 bg-slate-200"></span>atau dengan email <span class="h-px flex-1 bg-slate-200"></span>
  </div>
</div>

<div class="mt-6 rounded-xl bg-biru-50 px-4 py-3 text-xs text-biru-800 {{ $peran === 'warga' ? 'hidden' : '' }}" data-hanya="pegawai">
  Akun pegawai, Ketua RT, dan Ketua RW dibuatkan oleh admin kelurahan dan tidak dapat mendaftar sendiri.
</div>

<form method="post" action="{{ url('login') }}" class="mt-4 space-y-4" data-form novalidate>
    @csrf
    <input type="hidden" name="peran" value="{{ $peran }}" data-input-peran>

    <div>
        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="{{ old('email') }}"
               placeholder="nama@email.com"
               class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-biru-500 focus:ring-4 focus:ring-biru-100">
    </div>

    <div>
        <div class="mb-1.5 flex items-center justify-between">
            <label for="password" class="text-sm font-semibold text-slate-700">Kata sandi</label>
            <a href="{{ url('lupa-password') }}" class="text-xs font-semibold text-biru-700 hover:underline">Lupa kata sandi?</a>
        </div>
        <div class="relative">
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-12 text-sm outline-none transition focus:border-biru-500 focus:ring-4 focus:ring-biru-100">
            <button type="button" data-toggle-password="password" class="absolute inset-y-0 right-0 px-4 text-slate-400 hover:text-biru-700" aria-label="Tampilkan kata sandi">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>
    </div>

    <button type="submit" data-submit class="w-full rounded-xl bg-gradient-to-r from-biru-500 to-biru-700 px-4 py-3 text-sm font-semibold text-white shadow-lembut transition hover:from-biru-600 hover:to-biru-800 disabled:opacity-60">
        Masuk
    </button>
</form>

<p class="mt-6 text-center text-sm text-slate-600 {{ $peran === 'pegawai' ? 'hidden' : '' }}" data-hanya="warga">
    Belum punya akun? <a href="{{ url('daftar') }}" class="font-semibold text-biru-700 hover:underline">Daftar sebagai warga</a>
</p>
@endsection
