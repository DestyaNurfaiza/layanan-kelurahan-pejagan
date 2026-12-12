@extends('layouts.dash')
@section('isi')
<style>
/* Layout mandiri: tidak membutuhkan class Tailwind baru atau file CSS eksternal. */
#berita-admin-list { display: grid; grid-template-columns: minmax(0,1fr); gap: 16px; min-width: 0; }
#berita-admin-list .berita-admin-card { box-sizing: border-box; display: grid !important; grid-template-columns: minmax(0,1fr); align-items: start; gap: 16px; padding: 16px; min-width: 0; min-height: 0 !important; height: auto !important; max-height: none !important; }
#berita-admin-list .berita-admin-media { box-sizing: border-box; width: 100% !important; height: 168px !important; min-height: 0 !important; max-height: 168px !important; overflow: hidden; flex: none !important; }
#berita-admin-list .berita-admin-media img { display: block; width: 100% !important; height: 100% !important; object-fit: cover; }
#berita-admin-list .berita-admin-info { min-width: 0; overflow-wrap: anywhere; }
#berita-admin-list .berita-admin-actions { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; width: 100%; min-width: 0; align-items: center; }
#berita-admin-list .berita-admin-actions > * { min-width: 0; }
@media (min-width: 900px) {
  #berita-admin-list .berita-admin-card { grid-template-columns: 144px minmax(0,1fr); align-items: center; }
  #berita-admin-list .berita-admin-media { width: 144px !important; height: 96px !important; max-height: 96px !important; }
  #berita-admin-list .berita-admin-actions { grid-column: 1 / -1; display: flex; width: auto; flex-wrap: wrap; justify-content: flex-end; }
  #berita-admin-list .berita-admin-actions > * { flex: 0 1 auto; }
}
@media (min-width: 1250px) {
  #berita-admin-list .berita-admin-card { grid-template-columns: 144px minmax(0,1fr) auto; }
  #berita-admin-list .berita-admin-actions { grid-column: auto; max-width: 360px; }
}
@media (max-width: 899px) { #berita-admin-list .berita-admin-card { grid-template-columns: minmax(0,1fr); } }
</style>
<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
  <p class="text-sm text-slate-500">Berita yang diterbitkan tampil di halaman depan website (3 terbaru) dan di halaman Berita.</p>
  <a href="{{ url('pegawai/berita-form') }}" class="{{ KELAS_TOMBOL }} w-full text-center sm:w-auto">+ Tulis berita</a>
</div>

<div id="berita-admin-list" class="berita-admin-list mt-5">
  @foreach ($daftar as $b)
    <article class="berita-admin-card flex min-w-0 flex-col gap-4 overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 sm:p-4">
      <div class="berita-admin-media h-40 w-full overflow-hidden rounded-xl bg-gradient-to-br from-biru-400 to-biru-700">
        @if (gambar_publik_ada($b['gambar']))<img src="{{ asset($b['gambar']) }}" alt="" class="h-full w-full object-cover">@endif
      </div>
      <div class="berita-admin-info min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="rounded-full bg-biru-50 px-2 py-0.5 font-semibold text-biru-700">{{ $b['kategori'] }}</span>
          <span class="text-slate-400">{{ tanggal_indo($b['tanggal']) }}</span>
          @if ($b['terbit'])<span class="rounded-full bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">Terbit</span>@else<span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-500">Draf</span>@endif
        </div>
        @if (!empty($b['video_file']) || embed_video_berita($b['video_url'] ?? null))<span class="text-xs font-semibold text-biru-700">▶ Dengan video</span>@endif
        <h2 class="mt-1 break-words font-bold text-biru-950">{{ $b['judul'] }}</h2>
        <p class="line-clamp-2 break-words text-sm text-slate-500">{{ $b['ringkas'] }}</p>
      </div>
      <div class="berita-admin-actions grid w-full grid-cols-2 gap-2">
        <a href="{{ url('pegawai/berita-form?id=' . $b['id']) }}" aria-label="Edit berita {{ $b['judul'] }}" class="flex min-h-10 items-center justify-center rounded-lg bg-biru-50 px-3 py-2 text-center text-sm font-semibold text-biru-700 hover:bg-biru-100">Edit Berita</a>
        <form class="min-w-0" method="post" action="{{ url('pegawai/berita') }}">@csrf<input type="hidden" name="id" value="{{ $b['id'] }}"><input type="hidden" name="aksi" value="terbit">
          <button class="min-h-10 w-full rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">{{ $b['terbit'] ? 'Sembunyikan' : 'Terbitkan' }}</button></form>
        <form method="post" action="{{ url('pegawai/berita') }}" data-konfirmasi="Hapus berita ini?">@csrf<input type="hidden" name="id" value="{{ $b['id'] }}"><input type="hidden" name="aksi" value="hapus">
          <button class="min-h-10 w-full rounded-lg px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button></form>
      </div>
    </article>
  @endforeach
  @if (!$daftar)<p class="rounded-2xl border-2 border-dashed border-slate-200 p-10 text-center text-sm text-slate-500">Belum ada berita.</p>@endif
</div>
@endsection
