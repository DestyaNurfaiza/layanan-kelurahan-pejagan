@extends('layouts.auth')
@section('isi')
<span class="grid h-14 w-14 place-items-center rounded-2xl bg-kabut-200 text-biru-800">
  <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 118 0v3"/></svg>
</span>
<h1 class="mt-5 text-2xl font-extrabold text-biru-950">Lupa kata sandi?</h1>
@if (email_aktif() || app()->environment('local', 'testing'))
<p class="mt-1 text-sm text-slate-600">Masukkan email akun kamu. Kami kirimkan tautan untuk membuat kata sandi baru.</p>
@else
<p class="mt-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Pemulihan lewat email belum tersedia. Untuk akun Google, masuk dengan Google lalu buka <strong>Ubah Kata Sandi</strong>. Untuk akun lainnya, minta admin kelurahan mereset kata sandi melalui menu Kelola Akun.</p>
@if (config('services.google.client_id'))
<a href="{{ url('google-login') }}" class="mt-4 block rounded-xl border border-slate-300 px-4 py-3 text-center text-sm font-semibold text-biru-700">Masuk dengan Google</a>
@endif
@endif

@if (email_aktif() || app()->environment('local', 'testing'))
<form method="post" action="{{ url('lupa-password') }}" class="mt-6 space-y-4" data-form novalidate>
  @csrf
  <div>
    <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
    <input id="email" name="email" type="email" required maxlength="150" autocomplete="email" placeholder="nama@email.com"
           class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-biru-500 focus:ring-4 focus:ring-biru-100">
  </div>
  <button type="submit" data-submit class="w-full rounded-xl bg-biru-600 px-4 py-3 text-sm font-semibold text-white shadow-lembut hover:bg-biru-700 disabled:opacity-60">Kirim tautan reset</button>
</form>
@endif

<p class="mt-6 text-center text-sm"><a href="{{ url('login') }}" class="font-semibold text-biru-700 hover:underline">&larr; Kembali ke halaman masuk</a></p>
@endsection
