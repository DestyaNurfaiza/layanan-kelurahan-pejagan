@extends('layouts.dash')
@section('isi')
@php $kartu = 'rounded-3xl bg-white p-5 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-6'; @endphp
<div class="space-y-5">
  <!-- Sapaan -->
  <section class="muncul relative overflow-hidden rounded-3xl bg-white p-6 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-8">
    <div class="absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-biru-100/80 via-indigo-50/60 to-transparent"></div>
    <div class="relative grid items-center gap-4 md:grid-cols-[1fr_260px]">
      <div>
        <p class="text-sm font-medium text-slate-500">{{ salam_waktu() }}, {{ strtok($u['nama'], ' ') }} · {{ tanggal_indo(date('Y-m-d')) }}</p>
        <h2 class="mt-1 text-2xl font-extrabold leading-tight text-biru-950 sm:text-3xl">
          @if ($perluPeriksa)Ada <span class="text-biru-600">{{ $perluPeriksa }} pengajuan</span> menunggu diperiksa
          @else Semua pengajuan sudah ditangani @endif
        </h2>
        <a href="{{ url('pegawai/pengajuan?status=tindakan') }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-biru-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-biru-600/30 transition hover:shadow-xl">Buka antrean <span>&rarr;</span></a>
      </div>
      <div class="hidden h-40 md:block">{!! svg_ilustrasi('ilustrasi-petugas.svg') !!}</div>
    </div>
  </section>

  <!-- Angka -->
  <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    {!! kartu_angka('Perlu diperiksa', $perluPeriksa, 'periksa', 'amber', 'pegawai/pengajuan?status=tindakan', .05) !!}
    {!! kartu_angka('Menunggu TTD', $menungguTtd, 'ttd', 'indigo', 'pegawai/pengajuan?status=menunggu_ttd', .1) !!}
    {!! kartu_angka('Siap diambil', $siapDiambil, 'siap', 'emerald', 'pegawai/pengajuan?status=siap_diambil', .15) !!}
    {!! kartu_angka('Selesai bulan ini', $selesaiBulan, 'selesai', 'biru', 'pegawai/pengajuan?status=selesai', .2) !!}
  </div>

  <div class="grid items-start gap-5 xl:grid-cols-3">
    <!-- Pengajuan terbaru -->
    <section class="muncul min-w-0 {{ $kartu }} xl:col-span-2" style="--t:.25s">
      <div class="flex items-center justify-between">
        <h2 class="font-bold text-biru-950">Pengajuan terbaru</h2>
        <a href="{{ url('pegawai/pengajuan?status=semua') }}" class="text-sm font-semibold text-biru-700 hover:underline">Lihat semua</a>
      </div>
      @if (!$terbaru)
        <p class="mt-4 rounded-2xl bg-slate-50 p-8 text-center text-sm text-slate-500">Belum ada pengajuan.</p>
      @else
        <div class="-mx-5 mt-4 overflow-x-auto sm:-mx-6">
          <table class="w-full min-w-[560px] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-slate-400">
              <tr><th class="px-5 py-2 font-semibold sm:px-6">Pemohon</th><th class="px-3 py-2 font-semibold">Layanan</th><th class="px-3 py-2 font-semibold">Tanggal</th><th class="px-5 py-2 font-semibold sm:px-6">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              @foreach ($terbaru as $t)
                @php $pm = json_decode($t['data_pemohon'], true); @endphp
                <tr class="hover:bg-biru-50/50">
                  <td class="px-5 py-3 sm:px-6">
                    <a href="{{ url('pegawai/periksa?id=' . $t['id']) }}" class="font-semibold text-slate-800 hover:text-biru-700">{{ $pm['nama'] ?? '-' }}</a>
                    <span class="block whitespace-nowrap font-mono text-xs text-slate-400">{{ $t['kode'] }}</span>
                  </td>
                  <td class="px-3 py-3 text-slate-600">{{ $t['nama_layanan'] }}</td>
                  <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ tanggal_indo($t['diajukan_at']) }}</td>
                  <td class="px-5 py-3 sm:px-6">{!! badge_status($t['status']) !!}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <!-- Agenda -->
    <section class="muncul {{ $kartu }}" style="--t:.3s">
      <h2 class="font-bold text-biru-950">Perlu ditindaklanjuti</h2>
      <p class="mt-0.5 text-xs text-slate-500">Surat yang menunggu tanda tangan atau siap diserahkan.</p>
      <div class="mt-4 space-y-3">
        @foreach ($agenda as $g)
          @php $pm = json_decode($g['data_pemohon'], true); @endphp
          @php $ttd = $g['status'] === 'menunggu_ttd'; @endphp
          <a href="{{ url('pegawai/periksa?id=' . $g['id']) }}" class="flex items-center gap-3 rounded-2xl p-3 ring-1 ring-slate-100 transition hover:bg-biru-50/60 hover:ring-biru-200">
            <span class="h-10 w-1.5 shrink-0 rounded-full {{ $ttd ? 'bg-indigo-500' : 'bg-emerald-500' }}"></span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-semibold text-slate-800">{{ $pm['nama'] ?? '-' }}</span>
              <span class="block truncate text-xs text-slate-500">{{ $g['nama_layanan'] }}</span>
            </span>
            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $ttd ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $ttd ? 'Minta TTD' : 'Serahkan' }}</span>
          </a>
        @endforeach
        @if (!$agenda)<p class="rounded-2xl bg-slate-50 p-6 text-center text-sm text-slate-500">Tidak ada yang perlu ditindaklanjuti.</p>@endif
      </div>
    </section>
  </div>
</div>
@endsection
