@extends('layouts.dash')
@section('isi')
@php $v = fn (string $k) => old($k, $b[$k]); @endphp
<a href="{{ url('pegawai/berita') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Semua berita</a>

<form method="post" action="{{ url('pegawai/berita-form') }}" enctype="multipart/form-data" class="mt-4 grid gap-6 lg:grid-cols-[1fr_320px]" data-form novalidate>
  @csrf<input type="hidden" name="id" value="{{ $id }}">
  <section class="{{ KELAS_KARTU }} space-y-4">
    <div>
      <label class="{{ KELAS_LABEL }}" for="judul">Judul</label>
      <input id="judul" name="judul" required maxlength="200" value="{{ $v('judul') }}" class="{{ KELAS_INPUT }} text-base font-semibold">
    </div>
    <div>
      <label class="{{ KELAS_LABEL }}" for="ringkas">Ringkasan <span class="font-normal text-slate-400">(tampil di kartu, maks. 300 huruf; kosongkan untuk otomatis)</span></label>
      <textarea id="ringkas" name="ringkas" rows="2" maxlength="300" class="{{ KELAS_INPUT }}">{{ $v('ringkas') }}</textarea>
    </div>
    <div>
      <label class="{{ KELAS_LABEL }}" for="isi">Isi berita <span class="font-normal text-slate-400">(pisahkan paragraf dengan baris kosong)</span></label>
      <textarea id="isi" name="isi" required rows="12" class="{{ KELAS_INPUT }} leading-relaxed">{{ $v('isi') }}</textarea>
    </div>
  </section>

  <aside class="space-y-4">
    <section class="{{ KELAS_KARTU }} space-y-4">
      <div>
        <label class="{{ KELAS_LABEL }}" for="kategori">Kategori</label>
        <select id="kategori" name="kategori" class="{{ KELAS_INPUT }}">@foreach (KATEGORI_BERITA as $k)<option {{ $v('kategori') === $k ? 'selected' : '' }}>{{ $k }}</option>@endforeach</select>
      </div>
      <div>
        <label class="{{ KELAS_LABEL }}" for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="{{ $v('tanggal') }}" class="{{ KELAS_INPUT }}">
      </div>
      <label class="flex items-center gap-3 text-sm font-semibold text-slate-700">
        <input type="checkbox" name="terbit" value="1" {{ $v('terbit') ? 'checked' : '' }} class="h-4 w-4 accent-biru-600"> Terbitkan di website
      </label>
    </section>
    <section class="{{ KELAS_KARTU }}">
      <p class="{{ KELAS_LABEL }}">Foto <span class="font-normal text-slate-400">(JPG/PNG/WEBP, maks. {{ kel('upload_maks_mb') }} MB)</span></p>
      <img data-pratinjau="gambar" @if ($b['gambar']) src="{{ asset($b['gambar']) }}" @endif alt="" class="{{ $b['gambar'] ? '' : 'hidden' }} mb-3 aspect-[16/10] w-full rounded-xl object-cover">
      <label class="{{ KELAS_TOMBOL_GARIS }} w-full cursor-pointer">
        <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp" data-maks-mb="{{ kel('upload_maks_mb') }}" class="sr-only">
        {{ $b['gambar'] ? 'Ganti foto' : 'Pilih foto' }}
      </label>
      <p class="mt-2 text-xs" data-nama-file="gambar"></p>
      @if ($b['gambar'])
        <label class="mt-2 flex items-center gap-2 text-xs text-red-600"><input type="checkbox" name="hapus_gambar" value="1" class="accent-red-600"> Hapus foto</label>
      @endif
    </section>
    <button data-submit class="{{ KELAS_TOMBOL }} w-full">Simpan berita</button>
  </aside>
</form>
@endsection
