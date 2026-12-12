@extends('layouts.dash')
@section('isi')
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">Riwayat Pengajuan</h1>
    <p class="mt-1 text-sm text-slate-500">Daftar pengajuan surat warga yang Anda bantu.</p>
  </div>
  <a href="{{ url('rtrw/ajukan') }}" class="{{ KELAS_TOMBOL }} shrink-0">+ Ajukan Surat</a>
</div>

@include('partials.filter-pengajuan', [
  'actionUrl'     => url('rtrw/pengajuan'),
  'resetUrl'      => url('rtrw/pengajuan'),
  'showStatus'    => true,
  'showSumber'    => $u['role'] === 'rw',
  'showWilayah'   => $u['role'] === 'rw',
  'exportUrl'     => $exportUrl,
  'exportWordUrl' => $exportWordUrl,
])

<section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
  @if (!$daftar)
    <div class="p-10 text-center text-sm text-slate-500">
      Belum ada riwayat pengajuan.<br>
      <a href="{{ url('rtrw/ajukan') }}" class="mt-2 inline-block font-semibold text-biru-700 hover:underline">Ajukan surat untuk warga &rsaquo;</a>
    </div>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-5 py-3">Pemohon</th>
            <th class="px-3">Jenis Surat</th>
            <th class="px-3">Sumber</th>
            <th class="px-3">Tanggal</th>
            <th class="px-3">Status</th>
            <th class="px-5"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($daftar as $d)
            <tr class="hover:bg-biru-50/40">
              <td class="px-5 py-3">
                <span class="block font-semibold text-slate-800">{{ $d['nama_warga'] }}</span>
                <span class="text-xs text-slate-400">NIK {{ $d['nik_warga'] ?? '-' }} · <span class="font-mono">{{ $d['kode'] }}</span></span>
              </td>
              <td class="px-3">
                <span class="block font-medium text-slate-700">{{ $d['nama_layanan'] }}</span>
                <span class="block max-w-[220px] truncate text-xs text-slate-400">{{ $d['keperluan'] }}</span>
              </td>
              <td class="px-3">
                {!! badge_sumber_pengajuan($d['sumber_pengajuan']) !!}
                @if (!empty($d['nama_penginput']))
                  <span class="mt-1 block text-[11px] text-slate-400">Oleh {{ $d['nama_penginput'] }}</span>
                @endif
              </td>
              <td class="whitespace-nowrap px-3 text-slate-500">{{ tanggal_indo($d['diajukan_at'], true) }}</td>
              <td class="px-3">
                {!! badge_status($d['status']) !!}
                @if ($d['nomor_surat'])<span class="mt-1 block font-mono text-[11px] text-slate-400">{{ $d['nomor_surat'] }}</span>@endif
              </td>
              <td class="px-5 text-right">
                <a href="{{ url('rtrw/detail?id=' . $d['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 text-xs font-semibold text-biru-700 hover:bg-biru-100">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

@if ($jmlHal > 1)
  <div class="mt-4 flex items-center justify-between text-sm">
    <span class="text-slate-500">{{ $total }} pengajuan · halaman {{ $hal }}/{{ $jmlHal }}</span>
    <div class="flex gap-2">
      @if ($hal > 1)<a href="{{ $tautan(['hal' => $hal - 1]) }}" class="{{ KELAS_TOMBOL_GARIS }} !py-1.5">&larr; Sebelumnya</a>@endif
      @if ($hal < $jmlHal)<a href="{{ $tautan(['hal' => $hal + 1]) }}" class="{{ KELAS_TOMBOL_GARIS }} !py-1.5">Berikutnya &rarr;</a>@endif
    </div>
  </div>
@endif
@endsection
