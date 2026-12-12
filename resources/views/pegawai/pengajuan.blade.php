@extends('layouts.dash')
@section('isi')
<!-- Tab status -->
<div class="flex gap-2 overflow-x-auto pb-1">
  @foreach ($tab as $k => [$label, $st_])
    @php $n = $st_ ? array_sum(array_map(fn ($s) => (int) ($jumlahPerStatus[$s] ?? 0), $st_)) : array_sum($jumlahPerStatus); @endphp
    <a href="{{ $tautan(['status' => $k, 'hal' => null]) }}" class="flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $status === $k ? 'bg-biru-600 text-white shadow-lembut' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-biru-700' }}">
      {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $status === $k ? 'bg-white/25' : 'bg-slate-100' }}">{{ $n }}</span>
    </a>
  @endforeach
</div>

<!-- Saring -->
@include('partials.filter-pengajuan', [
  'actionUrl'     => url('pegawai/pengajuan'),
  'resetUrl'      => url('pegawai/pengajuan?status=' . $status),
  'hiddenStatus'  => $status,
  'showStatus'    => false,
  'showSumber'    => true,
  'showWilayah'   => true,
  'exportUrl'     => $exportUrl,
  'exportWordUrl' => $exportWordUrl,
])

<section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
  @if (!$daftar)
    <p class="p-10 text-center text-sm text-slate-500">Tidak ada pengajuan.</p>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr><th class="px-5 py-3">Pemohon</th><th class="px-3">Layanan</th><th class="px-3">Sumber</th><th class="px-3">Diajukan</th><th class="px-3">Status</th><th class="px-5"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($daftar as $d)
            <tr class="hover:bg-biru-50/40">
              <td class="px-5 py-3">
                <span class="block font-semibold text-slate-800">{{ $d['nama'] }}</span>
                <span class="text-xs text-slate-400">NIK {{ $d['nik'] ?? '-' }} · <span class="font-mono">{{ $d['kode'] }}</span></span>
              </td>
              <td class="px-3"><span class="block">{{ $d['nama_layanan'] }}</span><span class="block max-w-[220px] truncate text-xs text-slate-400">{{ $d['keperluan'] }}</span></td>
              <td class="px-3">
                {!! badge_sumber_pengajuan($d['sumber_pengajuan'] ?? 'mandiri') !!}
                @if (($d['sumber_pengajuan'] ?? 'mandiri') !== 'mandiri' && !empty($d['nama_penginput']))
                  <span class="mt-1 block text-[11px] text-slate-500">Oleh {{ $d['nama_penginput'] }}</span>
                @endif
                @if (!empty($d['rt_pengajuan']) || !empty($d['rw_pengajuan']))
                  <span class="block text-[11px] text-slate-400">RT {{ $d['rt_pengajuan'] ?? '-' }} / RW {{ $d['rw_pengajuan'] ?? '-' }}</span>
                @endif
              </td>
              <td class="whitespace-nowrap px-3 text-slate-500">{{ tanggal_indo($d['diajukan_at'], true) }}</td>
              <td class="px-3">{!! badge_status($d['status']) !!}@if ($d['nomor_surat'])<span class="mt-1 block font-mono text-[11px] text-slate-400">{{ $d['nomor_surat'] }}</span>@endif</td>
              <td class="px-5 text-right"><a href="{{ url('pegawai/periksa?id=' . $d['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 font-semibold text-biru-700 hover:bg-biru-100">Buka</a></td>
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
