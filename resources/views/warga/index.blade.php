@extends('layouts.dash')
@section('isi')
@php $kartu = 'rounded-3xl bg-white p-5 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-6'; @endphp
<div class="space-y-5">
  <!-- Sapaan -->
  <section class="muncul relative overflow-hidden rounded-3xl bg-white p-6 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-8">
    <div class="absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-biru-100/80 via-indigo-50/60 to-transparent"></div>
    <div class="relative grid items-center gap-4 md:grid-cols-[1fr_260px]">
      <div>
        <p class="text-sm font-medium text-slate-500">{{ salam_waktu() }},</p>
        <h2 class="mt-1 text-2xl font-extrabold leading-tight text-biru-950 sm:text-3xl">{{ $u['nama'] }}</h2>
        <p class="mt-2 max-w-md text-sm text-slate-500">Ajukan surat keterangan dan pantau prosesnya dari sini. Kamu akan dapat notifikasi setiap ada perubahan status.</p>
        <a href="{{ url('warga/ajukan') }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-biru-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-biru-600/30 transition hover:shadow-xl">+ Ajukan surat</a>
      </div>
      <div class="hidden h-40 md:block">{!! svg_ilustrasi('ilustrasi-petugas.svg') !!}</div>
    </div>
  </section>

  @if ($kurang)
    <div class="flex flex-col gap-3 rounded-3xl bg-amber-50 p-5 ring-1 ring-amber-200 sm:flex-row sm:items-center sm:justify-between">
      <div class="text-sm text-amber-900"><p class="font-bold">Profil belum lengkap</p><p class="mt-0.5">Belum diisi: {{ implode(', ', $kurang) }}.</p></div>
      <a href="{{ url('warga/profil') }}" class="{{ KELAS_TOMBOL }} shrink-0">Lengkapi profil</a>
    </div>
  @endif

  @if ($perlu)
    <a href="{{ url('warga/pengajuan') }}" class="block rounded-3xl bg-orange-50 p-5 text-sm text-orange-900 ring-1 ring-orange-200 hover:bg-orange-100/70">
      <b>{{ $perlu }} pengajuan perlu diperbaiki.</b> Buka pengajuan untuk melihat catatan petugas &rsaquo;
    </a>
  @endif

  <!-- Angka -->
  <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    {!! kartu_angka('Total pengajuan', $total, 'masuk', 'biru', 'warga/pengajuan', .05) !!}
    {!! kartu_angka('Sedang diproses', $proses, 'proses', 'amber', 'warga/pengajuan', .1) !!}
    {!! kartu_angka('Perlu perbaikan', $perlu, 'perbaikan', 'orange', 'warga/pengajuan', .15) !!}
    {!! kartu_angka('Siap diambil', $siap, 'siap', 'emerald', 'warga/pengajuan', .2) !!}
  </div>

  <div class="grid items-start gap-5 xl:grid-cols-3">
    <!-- Pengajuan terbaru -->
    <section class="muncul min-w-0 {{ $kartu }} xl:col-span-2" style="--t:.25s">
      <div class="flex items-center justify-between">
        <h2 class="font-bold text-biru-950">Pengajuan terbaru</h2>
        <a href="{{ url('warga/pengajuan') }}" class="text-sm font-semibold text-biru-700 hover:underline">Lihat semua</a>
      </div>
      @if (!$terbaru)
        <div class="mt-4 rounded-2xl bg-slate-50 p-8 text-center text-sm text-slate-500">
          Belum ada pengajuan.<br><a href="{{ url('warga/ajukan') }}" class="mt-2 inline-block font-semibold text-biru-700 hover:underline">Ajukan surat pertamamu &rsaquo;</a>
        </div>
      @else
        <div class="mt-4 space-y-3">
          @foreach ($terbaru as $t)
            <a href="{{ url('warga/detail?id=' . $t['id']) }}" class="flex items-center gap-3 rounded-2xl p-3 ring-1 ring-slate-100 transition hover:bg-biru-50/60 hover:ring-biru-200">
              <span class="hidden h-11 w-11 shrink-0 place-items-center rounded-2xl bg-biru-50 text-biru-600 sm:grid">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['ikon'] }}"/></svg>
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold text-slate-800">{{ $t['nama_layanan'] }}</span>
                <span class="block truncate text-xs text-slate-500"><span class="font-mono">{{ $t['kode'] }}</span> · {{ tanggal_indo($t['diajukan_at']) }}</span>
              </span>
              <span class="shrink-0">{!! badge_status($t['status']) !!}</span>
            </a>
          @endforeach
        </div>
      @endif
    </section>

    <!-- Notifikasi -->
    <section class="muncul {{ $kartu }}" style="--t:.3s">
      <div class="flex items-center justify-between">
        <h2 class="font-bold text-biru-950">Kabar terbaru</h2>
        <a href="{{ url('notifikasi') }}" class="text-sm font-semibold text-biru-700 hover:underline">Semua</a>
      </div>
      <div class="mt-4 divide-y divide-slate-100">
        @foreach ($notif as $n)
          <a href="{{ url('notifikasi?buka=' . $n['id']) }}" class="flex gap-3 py-3 first:pt-0 last:pb-0 hover:text-biru-700">
            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n['dibaca_at'] ? 'bg-slate-200' : 'bg-biru-600' }}"></span>
            <span class="min-w-0">
              <span class="block truncate text-sm font-semibold text-slate-800">{{ $n['judul'] }}</span>
              <span class="line-clamp-2 block text-xs text-slate-500">{{ $n['pesan'] }}</span>
              <span class="mt-0.5 block text-[11px] text-slate-400">{{ waktu_lalu($n['created_at']) }}</span>
            </span>
          </a>
        @endforeach
        @if (!$notif)<p class="rounded-2xl bg-slate-50 p-6 text-center text-sm text-slate-500">Belum ada kabar.</p>@endif
      </div>
    </section>
  </div>
</div>
@endsection
