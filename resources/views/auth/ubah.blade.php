@extends('layouts.auth')
@section('isi')
<a href="{{ url(halaman_awal($u)) }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Kembali ke dasbor</a>
<h1 class="mt-4 text-2xl font-extrabold text-biru-950">{{ $u['punya_sandi'] ? 'Ubah kata sandi' : 'Buat kata sandi' }}</h1>
<p class="mt-1 text-sm text-slate-600">
  {{ $u['punya_sandi'] ? 'Masukkan kata sandi lama, lalu kata sandi baru.' : 'Akun kamu terdaftar lewat Google. Buat kata sandi supaya bisa juga masuk dengan email.' }}
</p>

<form method="post" action="{{ url('ubah-password') }}" class="mt-6 space-y-4" data-form novalidate>
  @csrf
  @if ($u['punya_sandi'])
    @include('partials.field_password', ['namaField' => 'password_lama', 'labelField' => 'Kata sandi lama', 'autocomplete' => 'current-password', 'meter' => false])
  @endif
  @include('partials.field_password', ['namaField' => 'password', 'labelField' => 'Kata sandi baru', 'autocomplete' => 'new-password', 'meter' => true])
  @include('partials.field_password', ['namaField' => 'password_confirm', 'labelField' => 'Ulangi kata sandi baru', 'autocomplete' => 'new-password', 'meter' => false])
  <button type="submit" data-submit class="w-full rounded-xl bg-biru-600 px-4 py-3 text-sm font-semibold text-white shadow-lembut hover:bg-biru-700 disabled:opacity-60">Simpan</button>
</form>
@endsection
