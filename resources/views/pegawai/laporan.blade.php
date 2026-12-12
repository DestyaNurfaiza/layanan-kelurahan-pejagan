@extends('layouts.dash')
@section('isi')
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">Laporan Pengajuan Surat</h1>
    <p class="mt-1 text-sm text-slate-500">Periode: <b>{{ $rentang['label'] }}</b> · Rekapitulasi dan export laporan Excel (.xlsx).</p>
  </div>
</div>

@include('partials.filter-pengajuan', [
  'actionUrl'     => url('pegawai/laporan'),
  'resetUrl'      => url('pegawai/laporan'),
  'showStatus'    => true,
  'showSumber'    => true,
  'showWilayah'   => true,
  'exportUrl'     => $exportUrl,
  'exportWordUrl' => $exportWordUrl,
])

<!-- Ringkasan Statistik -->
<div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
  {!! kartu_angka('Total pengajuan', $stats['total'], 'masuk', 'biru') !!}
  {!! kartu_angka('Pemohon unik', $stats['pemohon_unik'], 'ttd', 'indigo') !!}
  {!! kartu_angka('Menunggu diperiksa', $stats['diajukan'], 'periksa', 'amber') !!}
  {!! kartu_angka('Sedang diperiksa', $stats['diperiksa'], 'proses', 'biru') !!}
  {!! kartu_angka('Perlu perbaikan', $stats['perbaikan'], 'perbaikan', 'orange') !!}
  {!! kartu_angka('Menunggu TTD', $stats['menunggu_ttd'], 'ttd', 'indigo') !!}
  {!! kartu_angka('Siap diambil', $stats['siap_diambil'], 'siap', 'emerald') !!}
  {!! kartu_angka('Selesai', $stats['selesai'], 'selesai', 'emerald') !!}
  {!! kartu_angka('Ditolak', $stats['ditolak'], 'perbaikan', 'orange') !!}
</div>

<!-- Ringkasan Sumber Pengajuan -->
<div class="mt-4 grid gap-3 sm:grid-cols-3">
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs font-medium text-slate-500">Pengajuan Mandiri</p>
    <p class="mt-1 text-2xl font-extrabold text-biru-950">{{ $stats['sumber_mandiri'] }}</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs font-medium text-slate-500">Melalui Ketua RT</p>
    <p class="mt-1 text-2xl font-extrabold text-sky-700">{{ $stats['sumber_rt'] }}</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs font-medium text-slate-500">Melalui Ketua RW</p>
    <p class="mt-1 text-2xl font-extrabold text-violet-700">{{ $stats['sumber_rw'] }}</p>
  </div>
</div>

<!-- Tabel Hasil Laporan -->
<section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
  @if (!$daftar)
    <div class="p-10 text-center text-sm text-slate-500">
      Tidak ada pengajuan pada filter yang dipilih. Ubah atau reset filter untuk melihat data lain.
    </div>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-5 py-3">Pemohon &amp; Kode</th>
            <th class="px-3">Jenis Surat</th>
            <th class="px-3">Sumber &amp; Wilayah</th>
            <th class="px-3">Tgl Pengajuan</th>
            <th class="px-3">Tgl Persetujuan</th>
            <th class="px-3">Status</th>
            <th class="px-5"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($daftar as $d)
            <tr class="hover:bg-biru-50/40">
              <td class="px-5 py-3">
                <span class="block font-semibold text-slate-800">{{ $d['nama'] }}</span>
                <span class="font-mono text-xs text-slate-400">{{ $d['kode'] }}</span>
              </td>
              <td class="px-3">
                <span class="block text-slate-700">{{ $d['nama_layanan'] }}</span>
                <span class="block max-w-[200px] truncate text-xs text-slate-400">{{ $d['keperluan'] }}</span>
              </td>
              <td class="px-3">
                {!! badge_sumber_pengajuan($d['sumber_pengajuan'] ?? 'mandiri') !!}
                <span class="mt-1 block text-xs text-slate-500">RT {{ $d['rt_pengajuan'] ?? '-' }} / RW {{ $d['rw_pengajuan'] ?? '-' }}</span>
              </td>
              <td class="whitespace-nowrap px-3 text-slate-500">{{ tanggal_indo($d['diajukan_at'], true) }}</td>
              <td class="whitespace-nowrap px-3 text-slate-500">{{ $d['disetujui_at'] ? tanggal_indo($d['disetujui_at'], true) : '-' }}</td>
              <td class="px-3">
                {!! badge_status($d['status']) !!}
                @if ($d['nomor_surat'])<span class="mt-1 block font-mono text-[11px] text-slate-400">{{ $d['nomor_surat'] }}</span>@endif
              </td>
              <td class="px-5 text-right">
                <a href="{{ url('pegawai/periksa?id=' . $d['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 text-xs font-semibold text-biru-700 hover:bg-biru-100">Detail</a>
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
