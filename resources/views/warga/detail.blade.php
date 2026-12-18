@extends('layouts.dash')
@section('isi')
<a href="{{ url('warga/pengajuan') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Semua pengajuan</a>

<div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">{{ $p['nama_layanan'] }}</h1>
    <p class="mt-1 text-sm text-slate-500">Kode <span class="font-mono font-semibold text-slate-700">{{ $p['kode'] }}</span> · diajukan {{ tanggal_indo($p['diajukan_at'], true) }}</p>
  </div>
  {!! badge_status($p['status']) !!}
</div>

<!-- Progres -->
<section class="{{ KELAS_KARTU }} mt-6">
  <ol class="grid grid-cols-5 gap-2">
    @php $i = 0; @endphp
    @foreach ($langkah as $k => $label)
      @php
        $selesai = $i < $posisi || ($i === $posisi && $p['status'] === 'selesai');
        $kini    = $i === $posisi && $p['status'] !== 'selesai';
        $warna   = $kini && in_array($p['status'], ['perbaikan'], true) ? 'bg-orange-500 text-white ring-orange-100'
                 : ($kini && $p['status'] === 'ditolak' ? 'bg-red-500 text-white ring-red-100'
                 : ($selesai || $kini ? 'bg-biru-600 text-white ring-biru-100' : 'bg-slate-100 text-slate-400 ring-transparent'));
      @endphp
      <li class="relative flex flex-col items-center text-center">
        @if ($i > 0)<span class="absolute right-1/2 top-4 h-0.5 w-full {{ $i <= $posisi ? 'bg-biru-500' : 'bg-slate-200' }}"></span>@endif
        <span class="relative grid h-8 w-8 place-items-center rounded-full text-xs font-bold ring-4 {{ $warna }}">{{ $selesai ? '✓' : $i + 1 }}</span>
        <span class="mt-2 text-[11px] font-semibold leading-tight sm:text-xs {{ $i <= $posisi ? 'text-slate-700' : 'text-slate-400' }}">{{ $label }}</span>
      </li>
      @php $i++; @endphp
    @endforeach
  </ol>
</section>

@if ($p['status'] === 'perbaikan')
  <div class="mt-5 flex flex-col gap-4 rounded-2xl border border-orange-200 bg-orange-50 p-5 sm:flex-row sm:items-center sm:justify-between">
    <div class="text-sm text-orange-900">
      <p class="font-bold">Pengajuan perlu diperbaiki</p>
      <p class="mt-1 whitespace-pre-line">{{ $p['catatan'] ?: 'Silakan periksa kembali data dan berkas kamu.' }}</p>
    </div>
    <a href="{{ url('warga/ajukan?edit=' . $p['id']) }}" class="{{ KELAS_TOMBOL }} shrink-0 !bg-orange-600 hover:!bg-orange-700">Perbaiki sekarang</a>
  </div>
@elseif ($p['status'] === 'ditolak')
  <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800">
    <p class="font-bold">Pengajuan ditolak</p>
    <p class="mt-1 whitespace-pre-line">{{ $p['catatan'] ?: '-' }}</p>
    <a href="{{ url('warga/ajukan?layanan=' . $p['layanan_id']) }}" class="mt-3 inline-block font-semibold underline">Ajukan ulang</a>
  </div>
@elseif ($p['status'] === 'siap_diambil')
  <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900">
    <p class="font-bold">Surat siap diambil di kantor kelurahan</p>
    <p class="mt-1">Bawa KTP asli dan sebutkan kode pengajuan <b>{{ $p['kode'] }}</b>. Jam layanan:
      @foreach (kel('jam_layanan') as $h => $j)@if ($j !== 'Tutup'){{ "$h $j" }}; @endif @endforeach</p>
    @if ($pengingat = pengingat_materai($p['syarat_layanan'] ?? ''))
      <p class="mt-1 font-semibold">{{ $pengingat }}</p>
    @endif
  </div>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
  <div class="space-y-6">
    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Data surat</h2>
      <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
        <div><dt class="text-xs text-slate-400">Petugas yang menangani</dt><dd class="font-medium">{{ $p['nama_petugas'] ?: 'Belum ditugaskan' }}</dd></div>
        <div><dt class="text-xs text-slate-400">NIK</dt><dd class="font-mono font-medium">{{ $p['pemohon']['nik'] ?? '-' }}</dd></div>
        <div><dt class="text-xs text-slate-400">Nomor KK</dt><dd class="font-mono font-medium">{{ $p['pemohon']['no_kk'] ?? '-' }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-xs text-slate-400">Keperluan</dt><dd class="font-medium">{{ $p['keperluan'] }}</dd></div>
        @foreach ($defIsian as $d)
          @continue($d['tipe'] === 'ahli_waris')
          <div><dt class="text-xs text-slate-400">{{ $d['label'] }}</dt><dd class="font-medium">{{ nilai_isian($d, $p['isian']) }}</dd></div>
        @endforeach
        @if ($p['nomor_surat'])
          <div><dt class="text-xs text-slate-400">Nomor surat</dt><dd class="font-mono font-semibold">{{ $p['nomor_surat'] }}</dd></div>
        @endif
        <div><dt class="text-xs text-slate-400">Tanggal pengajuan</dt><dd class="font-medium">{{ tanggal_indo($p['diajukan_at'], true) }} WIB</dd></div>
        @if (!empty($p['disetujui_at']))<div><dt class="text-xs text-slate-400">Tanggal persetujuan</dt><dd class="font-medium">{{ tanggal_indo($p['disetujui_at'], true) }} WIB</dd></div>@endif
        @if (!empty($p['tanggal_surat']))<div><dt class="text-xs text-slate-400">Tanggal surat</dt><dd class="font-medium">{{ tanggal_indo($p['tanggal_surat']) }}</dd></div>@endif
        @if (!empty($p['ditandatangani_at']))<div><dt class="text-xs text-slate-400">Tanggal penandatanganan</dt><dd class="font-medium">{{ tanggal_indo($p['ditandatangani_at'], true) }} WIB</dd></div>@endif
        @if (!empty($p['siap_diambil_at']))<div><dt class="text-xs text-slate-400">Tanggal siap diambil</dt><dd class="font-medium">{{ tanggal_indo($p['siap_diambil_at'], true) }} WIB</dd></div>@endif
        @if (!empty($p['selesai_at']))<div><dt class="text-xs text-slate-400">Tanggal selesai</dt><dd class="font-medium">{{ tanggal_indo($p['selesai_at'], true) }} WIB</dd></div>@endif
        @if (!empty($p['ditolak_at']))<div><dt class="text-xs text-slate-400">Tanggal penolakan</dt><dd class="font-medium text-red-700">{{ tanggal_indo($p['ditolak_at'], true) }} WIB</dd></div>@endif
      </dl>
      @foreach ($defIsian as $d)
        @continue($d['tipe'] !== 'ahli_waris')
        <h3 class="mt-5 text-sm font-semibold text-slate-700">{{ $d['label'] }}</h3>
        <div class="mt-2 overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="text-xs text-slate-400"><tr><th class="py-1 pr-3">No</th><th class="pr-3">Nama</th><th class="pr-3">Hubungan</th><th>Tempat, tgl lahir</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
              @foreach ((is_array($p['isian'][$d['kode']] ?? null) ? $p['isian'][$d['kode']] : []) as $n => $r)
                <tr><td class="py-2 pr-3">{{ $n + 1 }}</td><td class="pr-3 font-medium">{{ $r['nama'] ?? '' }}</td><td class="pr-3">{{ $r['hubungan'] ?? '' }}</td><td>{{ trim(($r['tempat_lahir'] ?? '') . ', ' . (($r['tanggal_lahir'] ?? '') ? tanggal_indo($r['tanggal_lahir']) : ''), ', ') ?: '-' }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endforeach
    </section>

    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Berkas yang diunggah</h2>
      <ul class="mt-3 divide-y divide-slate-100 text-sm">
        @foreach ($berkas as $b)
          <li class="flex items-center justify-between gap-3 py-2.5">
            <span><span class="block font-medium text-slate-800">{{ $b['syarat'] }}</span><span class="text-xs text-slate-400">{{ $b['nama_asli'] }} · {{ ukuran_file((int) $b['ukuran']) }}</span></span>
            <a href="{{ url('berkas?id=' . $b['id']) }}" target="_blank" rel="noopener" class="shrink-0 text-xs font-semibold text-biru-700 hover:underline">Lihat</a>
          </li>
        @endforeach
        @if (!$berkas)<li class="py-2 text-slate-400">Tidak ada berkas.</li>@endif
      </ul>
    </section>
  </div>

  <section class="{{ KELAS_KARTU }} self-start">
    <h2 class="font-bold text-biru-950">Riwayat</h2>
    <ol class="relative mt-4 space-y-5 border-l-2 border-slate-100 pl-5">
      @foreach (array_reverse($riwayat) as $r)
        <li class="relative">
          <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full bg-biru-500 ring-4 ring-white"></span>
          <p class="text-sm font-semibold text-slate-800">{{ label_status($r['status']) }}</p>
          <p class="text-xs text-slate-400">{{ tanggal_indo($r['created_at'], true) }}{{ $r['role_oleh'] && $r['role_oleh'] !== 'warga' ? ' · oleh petugas' : '' }}</p>
          @if ($r['catatan'])<p class="mt-1 whitespace-pre-line text-xs text-slate-600">{{ $r['catatan'] }}</p>@endif
        </li>
      @endforeach
    </ol>
  </section>
</div>
@endsection
