@extends('layouts.dash')
@section('isi')
<div class="mx-auto max-w-2xl">
  <h1 class="text-2xl font-extrabold text-biru-950">Profil Saya</h1>
  <p class="mt-1 text-sm text-slate-600">Informasi akun {{ label_role($u['role']) }}. Wilayah penugasan hanya dapat diubah oleh admin kelurahan.</p>

  <form method="post" action="{{ url('rtrw/profil') }}" class="mt-6 space-y-6" data-form novalidate>
    @csrf
    <section class="{{ KELAS_KARTU }}">
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="{{ KELAS_LABEL }}" for="nama">Nama lengkap <span class="text-red-500">*</span></label>
          <input id="nama" name="nama" required maxlength="100" value="{{ old('nama', $p['nama'] ?? '') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}" for="no_hp">Nomor telepon</label>
          <input id="no_hp" name="no_hp" inputmode="tel" maxlength="20" value="{{ old('no_hp', $p['no_hp'] ?? '') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">Email</label>
          <input value="{{ $p['email'] ?? '-' }}" readonly class="{{ KELAS_INPUT }} bg-slate-50 text-slate-500">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">Peran</label>
          <input value="{{ label_role($u['role']) }}" readonly class="{{ KELAS_INPUT }} bg-slate-50 text-slate-500">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">Wilayah Penugasan</label>
          <input value="{{ $u['role'] === 'rt' ? 'RT ' . ($u['rt'] ?? '-') . ' / RW ' . ($u['rw'] ?? '-') : 'RW ' . ($u['rw'] ?? '-') }}" readonly class="{{ KELAS_INPUT }} bg-slate-50 text-slate-500">
        </div>
      </div>
    </section>

    <button data-submit class="{{ KELAS_TOMBOL }}">Simpan Profil</button>
  </form>
</div>
@endsection
