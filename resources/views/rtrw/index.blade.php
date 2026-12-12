@extends('layouts.dash')
@section('isi')
@php
  $kartu = 'rounded-3xl bg-white p-5 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-6';
  $wilayah = $u['role'] === 'rt'
      ? 'RT ' . ($u['rt'] ?? '-') . ' / RW ' . ($u['rw'] ?? '-')
      : 'RW ' . ($u['rw'] ?? '-');
@endphp
<div class="space-y-5">
  <!-- Sapaan -->
  <section class="muncul relative overflow-hidden rounded-3xl bg-white p-6 shadow-[0_12px_32px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-8">
    <div class="absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-biru-100/80 via-indigo-50/60 to-transparent"></div>
    <div class="relative grid items-center gap-4 md:grid-cols-[1fr_260px]">
      <div>
        <p class="text-sm font-medium text-slate-500">{{ salam_waktu() }}, · {{ label_role($u['role']) }} ({{ $wilayah }})</p>
        <h2 class="mt-1 text-2xl font-extrabold leading-tight text-biru-950 sm:text-3xl">{{ $u['nama'] }}</h2>
        <p class="mt-2 max-w-lg text-sm text-slate-500">Bantu warga di wilayah {{ $wilayah }} dalam pendataan identitas dan pengajuan surat administrasi ke {{ kel('nama') }}.</p>
        <div class="mt-5 flex flex-wrap gap-3">
          <a href="{{ url('rtrw/ajukan') }}" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-biru-600 to-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-biru-600/30 transition hover:shadow-xl">+ Ajukan Surat</a>
          <a href="{{ url('rtrw/warga/form') }}" class="inline-flex items-center gap-2 rounded-full border border-biru-200 bg-white px-5 py-2.5 text-sm font-semibold text-biru-700 shadow-sm transition hover:bg-biru-50">+ Tambah Warga</a>
        </div>
      </div>
      <div class="hidden h-40 md:block">{!! svg_ilustrasi('ilustrasi-petugas.svg') !!}</div>
    </div>
  </section>

  @if ($perbaikan > 0)
    <a href="{{ url('rtrw/pengajuan?status=perbaikan') }}" class="block rounded-3xl bg-orange-50 p-5 text-sm text-orange-900 ring-1 ring-orange-200 hover:bg-orange-100/70">
      <b>{{ $perbaikan }} pengajuan membutuhkan perbaikan.</b> Buka riwayat pengajuan untuk melihat catatan petugas kelurahan &rsaquo;
    </a>
  @endif

  <!-- Statistik -->
  <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    {!! kartu_angka('Warga di wilayah', $totalWarga, 'masuk', 'biru', 'rtrw/warga', .05) !!}
    {!! kartu_angka('Total dibantu', $totalPengajuan, 'ttd', 'indigo', 'rtrw/pengajuan', .08) !!}
    {!! kartu_angka('Menunggu diperiksa', $menunggu, 'periksa', 'amber', 'rtrw/pengajuan?status=diajukan', .11) !!}
    {!! kartu_angka('Dalam proses', $proses, 'proses', 'biru', 'rtrw/pengajuan?status=diperiksa', .14) !!}
    {!! kartu_angka('Perlu perbaikan', $perbaikan, 'perbaikan', 'orange', 'rtrw/pengajuan?status=perbaikan', .17) !!}
    {!! kartu_angka('Siap diambil', $siapDiambil, 'siap', 'emerald', 'rtrw/pengajuan?status=siap_diambil', .20) !!}
    {!! kartu_angka('Selesai', $selesai, 'selesai', 'emerald', 'rtrw/pengajuan?status=selesai', .23) !!}
    {!! kartu_angka('Ditolak', $ditolak, 'perbaikan', 'orange', 'rtrw/pengajuan?status=ditolak', .26) !!}
  </div>

  <!-- Pengajuan Terbaru -->
  <section class="muncul {{ $kartu }}" style="--t:.3s">
    <div class="flex items-center justify-between">
      <h2 class="font-bold text-biru-950">Pengajuan terbaru yang dibantu</h2>
      <a href="{{ url('rtrw/pengajuan') }}" class="text-sm font-semibold text-biru-700 hover:underline">Lihat semua</a>
    </div>
    @if (!$terbaru)
      <div class="mt-4 rounded-2xl bg-slate-50 p-8 text-center text-sm text-slate-500">
        Belum ada pengajuan surat yang dibantu.<br>
        <a href="{{ url('rtrw/ajukan') }}" class="mt-2 inline-block font-semibold text-biru-700 hover:underline">Ajukan surat untuk warga &rsaquo;</a>
      </div>
    @else
      <div class="-mx-5 mt-4 overflow-x-auto sm:-mx-6">
        <table class="w-full min-w-[600px] text-left text-sm">
          <thead class="text-xs uppercase tracking-wide text-slate-400">
            <tr>
              <th class="px-5 py-2 font-semibold sm:px-6">Pemohon</th>
              <th class="px-3 py-2 font-semibold">Jenis Surat</th>
              <th class="px-3 py-2 font-semibold">Tanggal</th>
              <th class="px-3 py-2 font-semibold">Status</th>
              <th class="px-5 py-2 sm:px-6"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @foreach ($terbaru as $t)
              <tr class="hover:bg-biru-50/50">
                <td class="px-5 py-3 sm:px-6">
                  <span class="block font-semibold text-slate-800">{{ $t['nama_warga'] }}</span>
                  <span class="font-mono text-xs text-slate-400">{{ $t['kode'] }}</span>
                </td>
                <td class="px-3 py-3 text-slate-700">{{ $t['nama_layanan'] }}</td>
                <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ tanggal_indo($t['diajukan_at']) }}</td>
                <td class="px-3 py-3">{!! badge_status($t['status']) !!}</td>
                <td class="px-5 py-3 text-right sm:px-6">
                  <a href="{{ url('rtrw/detail?id=' . $t['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 text-xs font-semibold text-biru-700 hover:bg-biru-100">Detail</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
</div>
@endsection
