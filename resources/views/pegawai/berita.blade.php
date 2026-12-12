@extends('layouts.dash')
@section('isi')
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <p class="text-sm text-slate-500">Berita yang diterbitkan tampil di halaman depan website (3 terbaru) dan di halaman Berita.</p>
  <a href="{{ url('pegawai/berita-form') }}" class="{{ KELAS_TOMBOL }}">+ Tulis berita</a>
</div>

<div class="mt-5 grid gap-4">
  @foreach ($daftar as $b)
    <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
      <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-biru-400 to-biru-700 sm:w-36">
        @if ($b['gambar'])<img src="{{ asset($b['gambar']) }}" alt="" class="h-full w-full object-cover">@endif
      </div>
      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="rounded-full bg-biru-50 px-2 py-0.5 font-semibold text-biru-700">{{ $b['kategori'] }}</span>
          <span class="text-slate-400">{{ tanggal_indo($b['tanggal']) }}</span>
          @if ($b['terbit'])<span class="rounded-full bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">Terbit</span>@else<span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-500">Draf</span>@endif
        </div>
        <h2 class="mt-1 truncate font-bold text-biru-950">{{ $b['judul'] }}</h2>
        <p class="truncate text-sm text-slate-500">{{ $b['ringkas'] }}</p>
      </div>
      <div class="flex shrink-0 gap-2">
        <a href="{{ url('pegawai/berita-form?id=' . $b['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 text-sm font-semibold text-biru-700 hover:bg-biru-100">Ubah</a>
        <form method="post" action="{{ url('pegawai/berita') }}">@csrf<input type="hidden" name="id" value="{{ $b['id'] }}"><input type="hidden" name="aksi" value="terbit">
          <button class="rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600 hover:bg-slate-200">{{ $b['terbit'] ? 'Sembunyikan' : 'Terbitkan' }}</button></form>
        <form method="post" action="{{ url('pegawai/berita') }}" data-konfirmasi="Hapus berita ini?">@csrf<input type="hidden" name="id" value="{{ $b['id'] }}"><input type="hidden" name="aksi" value="hapus">
          <button class="rounded-lg px-3 py-1.5 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button></form>
      </div>
    </article>
  @endforeach
  @if (!$daftar)<p class="rounded-2xl border-2 border-dashed border-slate-200 p-10 text-center text-sm text-slate-500">Belum ada berita.</p>@endif
</div>
@endsection
