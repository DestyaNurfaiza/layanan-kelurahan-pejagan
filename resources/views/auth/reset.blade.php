@extends('layouts.auth')
@section('isi')
@if (!$reset)
  <span class="grid h-14 w-14 place-items-center rounded-2xl bg-red-50 text-red-600">
    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
  </span>
  <h1 class="mt-5 text-2xl font-extrabold text-biru-950">Tautan tidak berlaku</h1>
  <p class="mt-2 text-sm text-slate-600">Tautan reset sudah kedaluwarsa, sudah pernah dipakai, atau tidak lengkap. Silakan minta tautan baru.</p>
  <a href="{{ url('lupa-password') }}" class="mt-6 block w-full rounded-xl bg-biru-600 px-4 py-3 text-center text-sm font-semibold text-white hover:bg-biru-700">Minta tautan baru</a>
@else
  <span class="grid h-14 w-14 place-items-center rounded-2xl bg-biru-100 text-biru-700">
    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 7a3 3 0 11-6 0 3 3 0 016 0zM4 21v-1a6 6 0 0112 0v1M19 11l2 2-4 4-2-2"/></svg>
  </span>
  <h1 class="mt-5 text-2xl font-extrabold text-biru-950">Buat kata sandi baru</h1>
  <p class="mt-1 text-sm text-slate-600">Untuk akun <span class="font-semibold text-slate-800">{{ $reset['email'] }}</span></p>

  <form method="post" action="{{ url('reset-password') }}" class="mt-6 space-y-4" data-form novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    @include('partials.field_password', ['namaField' => 'password', 'labelField' => 'Kata sandi baru', 'autocomplete' => 'new-password', 'meter' => true])
    @include('partials.field_password', ['namaField' => 'password_confirm', 'labelField' => 'Ulangi kata sandi baru', 'autocomplete' => 'new-password', 'meter' => false])
    <button type="submit" data-submit class="w-full rounded-xl bg-biru-600 px-4 py-3 text-sm font-semibold text-white shadow-lembut hover:bg-biru-700 disabled:opacity-60">Simpan kata sandi</button>
  </form>
@endif
@endsection
