@extends('layouts.dash')
@section('isi')
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">Pengajuan saya</h1>
    <p class="mt-1 text-sm text-slate-600">Semua surat yang pernah kamu ajukan.</p>
  </div>
  <a href="{{ url('warga/ajukan') }}" class="{{ KELAS_TOMBOL }}">+ Ajukan surat baru</a>
</div>

@include('partials.filter-pengajuan', [
  'actionUrl'   => url('warga/pengajuan'),
  'resetUrl'    => url('warga/pengajuan'),
  'showStatus'  => true,
  'showSumber'  => false,
  'showWilayah' => false,
  'exportUrl'   => null,
])

@if (!$daftar)
  <div class="mt-8 rounded-2xl border-2 border-dashed border-slate-200 bg-white p-10 text-center">
    <p class="font-semibold text-slate-700">Belum ada pengajuan</p>
    <p class="mt-1 text-sm text-slate-500">Mulai dengan memilih jenis surat yang kamu butuhkan.</p>
  </div>
@else
  <div class="mt-6 space-y-3">
    @foreach ($daftar as $d)
      <a href="{{ url('warga/detail?id=' . $d['id']) }}" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-biru-300 hover:shadow-md sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
          <p class="font-bold text-biru-950">{{ $d['nama_layanan'] }}</p>
          <p class="mt-0.5 truncate text-sm text-slate-500">{{ $d['keperluan'] }}</p>
          <p class="mt-1 text-xs text-slate-400"><span class="font-mono">{{ $d['kode'] }}</span> · {{ tanggal_indo($d['diajukan_at']) }}</p>
        </div>
        {!! badge_status($d['status']) !!}
      </a>
    @endforeach
  </div>
@endif
@endsection
