@extends('layouts.dash')
@section('isi')
@php $v = fn (string $k) => old($k, $b[$k] ?? null); @endphp
<a href="{{ url('pegawai/berita') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Semua berita</a>
<div class="mt-4 flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
  <div>
    <h2 class="break-words text-xl font-extrabold text-biru-950">{{ $id ? 'Edit Berita' : 'Tulis Berita Baru' }}</h2>
    <p class="mt-1 text-sm text-slate-500">{{ $id ? 'Perbarui isi, foto, dan video berita tanpa membuat berita baru.' : 'Tambahkan informasi, foto, atau video untuk berita.' }}</p>
  </div>
  @if ($id)
    <a href="{{ url('berita?id=' . $id) }}" target="_blank" rel="noopener noreferrer" class="{{ KELAS_TOMBOL_GARIS }} w-full text-center sm:w-auto">Lihat di website</a>
  @endif
</div>

<form method="post" action="{{ url('pegawai/berita-form') }}" enctype="multipart/form-data" class="mt-4 grid min-w-0 grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(260px,320px)] lg:gap-6" data-form novalidate>
  @csrf<input type="hidden" name="id" value="{{ $id }}">
  @if (config('services.supabase.storage_enabled'))
    <input type="hidden" name="video_upload" value="" data-video-upload="{{ url('pegawai/berita/video-upload') }}">
  @endif
  <section class="{{ KELAS_KARTU }} min-w-0 space-y-4">
    <div>
      <label class="{{ KELAS_LABEL }}" for="judul">Judul</label>
      <input id="judul" name="judul" required maxlength="200" value="{{ $v('judul') }}" class="{{ KELAS_INPUT }} w-full min-w-0 text-base font-semibold">
    </div>
    <div>
      <label class="{{ KELAS_LABEL }}" for="ringkas">Ringkasan <span class="font-normal text-slate-400">(tampil di kartu, maks. 300 huruf; kosongkan untuk otomatis)</span></label>
      <textarea id="ringkas" name="ringkas" rows="2" maxlength="300" class="{{ KELAS_INPUT }} w-full min-w-0">{{ $v('ringkas') }}</textarea>
    </div>
    <div>
      <label class="{{ KELAS_LABEL }}" for="isi">Isi berita <span class="font-normal text-slate-400">(pisahkan paragraf dengan baris kosong)</span></label>
      <textarea id="isi" name="isi" required rows="12" class="{{ KELAS_INPUT }} w-full min-w-0 leading-relaxed">{{ $v('isi') }}</textarea>
    </div>
  </section>

  <aside class="min-w-0 space-y-4">
    <section class="{{ KELAS_KARTU }} space-y-4">
      <div>
        <label class="{{ KELAS_LABEL }}" for="kategori">Kategori</label>
        <select id="kategori" name="kategori" class="{{ KELAS_INPUT }} w-full min-w-0">@foreach (KATEGORI_BERITA as $k)<option {{ $v('kategori') === $k ? 'selected' : '' }}>{{ $k }}</option>@endforeach</select>
      </div>
      <div>
        <label class="{{ KELAS_LABEL }}" for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="{{ $v('tanggal') }}" class="{{ KELAS_INPUT }} w-full min-w-0">
      </div>
      <label class="flex items-center gap-3 text-sm font-semibold text-slate-700">
        <input type="checkbox" name="terbit" value="1" {{ $v('terbit') ? 'checked' : '' }} class="h-4 w-4 accent-biru-600"> Terbitkan di website
      </label>
    </section>
    <section class="{{ KELAS_KARTU }}">
      <p class="{{ KELAS_LABEL }}">Foto <span class="font-normal text-slate-400">(JPG/PNG/WEBP, maks. {{ kel('upload_maks_mb') }} MB)</span></p>
      <img data-pratinjau="gambar" @if (gambar_publik_ada($b['gambar'])) src="{{ asset($b['gambar']) }}" @endif alt="" class="{{ gambar_publik_ada($b['gambar']) ? '' : 'hidden' }} mb-3 aspect-[16/10] w-full rounded-xl object-cover">
      <label class="{{ KELAS_TOMBOL_GARIS }} flex w-full cursor-pointer items-center justify-center text-center">
        <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp" data-maks-mb="{{ kel('upload_maks_mb') }}" class="sr-only">
        {{ $b['gambar'] ? 'Ganti foto' : 'Pilih foto' }}
      </label>
      <p class="mt-2 text-xs" data-nama-file="gambar"></p>
      @if ($id && gambar_publik_ada($b['gambar'] ?? null))
        <p class="mt-2 text-xs text-slate-500">Foto saat ini tetap dipakai jika kamu tidak memilih foto pengganti.</p>
      @endif
      @if ($b['gambar'])
        <label class="mt-2 flex items-center gap-2 text-xs text-red-600"><input type="checkbox" name="hapus_gambar" value="1" class="accent-red-600"> Hapus foto</label>
      @endif
    </section>
    <section class="{{ KELAS_KARTU }} space-y-3">
      <label class="{{ KELAS_LABEL }}" for="video_url">Tautan video (YouTube / Vimeo)</label>
      <input id="video_url" type="url" name="video_url" value="{{ $v('video_url') }}" maxlength="255" placeholder="https://www.youtube.com/watch?v=..." class="{{ KELAS_INPUT }} w-full min-w-0">
      <p class="text-xs text-slate-500">Opsional. Jika ada video MP4 yang diunggah, video MP4 ditampilkan sebagai prioritas.</p>
      <label class="{{ KELAS_LABEL }}" for="video_file">Upload video MP4 (maks. 20 MB)</label>
      <input id="video_file" type="file" name="video_file" accept="video/mp4" data-maks-mb="20" class="block w-full min-w-0 max-w-full text-sm text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
      <p class="text-xs text-slate-500" data-nama-file="video_file">Kosongkan untuk mempertahankan file video yang lama.</p>
      @if (!empty($b['video_file']) && gambar_publik_ada($b['video_file']))
        <video controls preload="metadata" class="aspect-video w-full rounded-xl" src="{{ asset($b['video_file']) }}"></video>
      @elseif (embed_video_berita($b['video_url'] ?? null))
        <p class="text-xs text-emerald-700">Tautan video saat ini valid dan akan ditampilkan di berita.</p>
      @endif
      @if (!empty($b['video_file']) || !empty($b['video_url']))
        <label class="flex items-center gap-2 text-xs text-red-600"><input type="checkbox" name="hapus_video" value="1"> Hapus video saat ini</label>
      @endif
    </section>
    <button type="submit" data-submit class="{{ KELAS_TOMBOL }} min-h-11 w-full">{{ $id ? 'Simpan Perubahan' : 'Terbitkan / Simpan Berita' }}</button>
  </aside>
</form>
@endsection
