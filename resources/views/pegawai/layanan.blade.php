@extends('layouts.dash')
@section('isi')
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <p class="max-w-2xl text-sm text-slate-500">Atur jenis surat, syarat berkas, isian khusus, dan kalimat isi surat. Perubahan langsung berlaku untuk pengajuan baru, tanpa mengubah program.</p>
  <a href="{{ url('pegawai/layanan-form') }}" class="{{ KELAS_TOMBOL }}">+ Tambah layanan</a>
</div>

<form action="{{ url('pegawai/layanan') }}" method="get" role="search" class="mt-5 flex gap-2 md:hidden">
  <input type="search" name="cari" maxlength="100" value="{{ $cari ?? '' }}" placeholder="Cari jenis surat (mis. ijin)…" aria-label="Cari jenis layanan" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-biru-500">
  <button type="submit" class="rounded-xl bg-biru-600 px-4 py-2 text-sm font-semibold text-white">Cari</button>
</form>
@if (!empty($cari))
  <div class="mt-5 flex items-center justify-between gap-3 rounded-xl bg-biru-50 px-4 py-3 text-sm text-biru-900" role="status">
    <span>{{ count($daftar) }} layanan ditemukan untuk <strong>“{{ $cari }}”</strong>.</span>
    <a href="{{ url('pegawai/layanan') }}" class="shrink-0 font-bold text-biru-700 underline">Hapus filter</a>
  </div>
@endif
@if (empty($daftar))
  <div class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-10 text-center text-slate-500">Tidak ada jenis layanan yang cocok. Coba kata kunci lain.</div>
@endif

@foreach (layanan_per_seksi($daftar) as $kunciSeksi => $isiSeksi)
<h2 class="mt-7 flex items-center gap-3 text-sm font-bold uppercase tracking-wider text-biru-700">{{ nama_seksi($kunciSeksi) }} <span class="rounded-full bg-biru-50 px-2 py-0.5 text-[11px]">{{ count($isiSeksi) }}</span><span class="h-px flex-1 bg-biru-100"></span></h2>
<div class="mt-3 grid gap-4 md:grid-cols-2">
  @foreach ($isiSeksi as $l)
    <article class="rounded-2xl border border-slate-200 bg-white p-5 {{ $l['aktif'] ? '' : 'opacity-60' }}">
      <div class="flex items-start gap-4">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-biru-500 to-biru-800 text-white">
          <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $l['ikon'] }}"/></svg>
        </span>
        <div class="min-w-0 flex-1">
          <h2 class="font-bold text-biru-950">{{ $l['nama'] }}</h2>
          <p class="text-xs text-slate-400">Kode surat {{ $l['kode_surat'] }} · {{ $l['jenis'] === 'pernyataan' ? 'pernyataan · ' : '' }}{{ $l['mengetahui'] ? 'mengetahui ' . implode(' & ', array_map(fn ($j) => ucwords(strtolower($j)), daftar_mengetahui($l['mengetahui']))) . ' · ' : '' }}{{ count(parse_syarat($l['syarat'])) }} syarat · {{ count(parse_isian($l['isian'])) }} isian · {{ (int) $l['jml'] }} pengajuan</p>
          <p class="mt-1 text-sm text-slate-500">{{ $l['ringkas'] }}</p>
        </div>
        @if ($l['aktif'])<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>@else<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">Nonaktif</span>@endif
      </div>
      <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
        <a href="{{ url('pegawai/layanan-form?id=' . $l['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 text-sm font-semibold text-biru-700 hover:bg-biru-100">Ubah</a>
        <form method="post" action="{{ url('pegawai/layanan') }}">@csrf<input type="hidden" name="id" value="{{ $l['id'] }}"><input type="hidden" name="aksi" value="aktif">
          <button class="rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600 hover:bg-slate-200">{{ $l['aktif'] ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        @if (!$l['jml'])
          <form method="post" action="{{ url('pegawai/layanan') }}" data-konfirmasi="Hapus layanan ini?">@csrf<input type="hidden" name="id" value="{{ $l['id'] }}"><input type="hidden" name="aksi" value="hapus">
            <button class="rounded-lg px-3 py-1.5 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button></form>
        @endif
      </div>
    </article>
  @endforeach
</div>
@endforeach
@endsection
