@extends('layouts.dash')
@section('isi')
<a href="{{ url('rtrw/warga') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Kembali ke Data Warga</a>

<div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">{{ $warga['nama'] }}</h1>
    <p class="mt-1 text-sm text-slate-500">NIK <span class="font-mono font-semibold text-slate-700">{{ $warga['nik'] ?? '-' }}</span> · RT {{ $warga['rt'] ?? '-' }} / RW {{ $warga['rw'] ?? '-' }}</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <a href="{{ url('rtrw/warga/form?id=' . $warga['id']) }}" class="{{ KELAS_TOMBOL_GARIS }}">Ubah Data</a>
    <a href="{{ url('rtrw/ajukan?warga=' . $warga['id']) }}" class="{{ KELAS_TOMBOL }}">+ Ajukan Surat</a>
  </div>
</div>

@if ($kurang)
  <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
    <div><b>Data warga belum lengkap.</b> Belum diisi: {{ implode(', ', $kurang) }}.</div>
    <a href="{{ url('rtrw/warga/form?id=' . $warga['id']) }}" class="{{ KELAS_TOMBOL }} shrink-0">Lengkapi Data</a>
  </div>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-[1fr_1.2fr]">
  <section class="{{ KELAS_KARTU }}">
    <h2 class="font-bold text-biru-950">Identitas Warga</h2>
    @php $snap = snapshot_pemohon($warga); @endphp
    <dl class="mt-4 space-y-2.5 text-sm">
      @foreach (FIELD_PEMOHON as $k => $label)
        <div>
          <dt class="text-xs text-slate-400">{{ $label }}</dt>
          <dd class="font-medium text-slate-800">{{ $snap[$k] ?: '-' }}</dd>
        </div>
      @endforeach
      <div>
        <dt class="text-xs text-slate-400">Nomor KK</dt>
        <dd class="font-mono font-medium text-slate-800">{{ $warga['no_kk'] ?: '-' }}</dd>
      </div>
      <div>
        <dt class="text-xs text-slate-400">Nomor HP/WA</dt>
        <dd class="font-medium text-slate-800">{{ $warga['no_hp'] ?: '-' }}</dd>
      </div>
      <div>
        <dt class="text-xs text-slate-400">Email / Status Akun</dt>
        <dd class="font-medium text-slate-800">{{ $warga['email'] ?: 'Belum memiliki akun mandiri (didata oleh RT/RW)' }}</dd>
      </div>
    </dl>
  </section>

  <section class="{{ KELAS_KARTU }} self-start">
    <h2 class="font-bold text-biru-950">Riwayat Pengajuan yang Dibantu</h2>
    @if (!$riwayatPengajuan)
      <p class="mt-4 rounded-2xl bg-slate-50 p-6 text-center text-sm text-slate-500">Belum ada riwayat pengajuan untuk warga ini.</p>
    @else
      <div class="mt-4 divide-y divide-slate-100">
        @foreach ($riwayatPengajuan as $rp)
          <a href="{{ url('rtrw/detail?id=' . $rp['id']) }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0 hover:bg-biru-50/50 rounded-xl px-2">
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-slate-800">{{ $rp['nama_layanan'] }}</p>
              <p class="text-xs text-slate-500"><span class="font-mono">{{ $rp['kode'] }}</span> · {{ tanggal_indo($rp['diajukan_at']) }} · {{ label_sumber_pengajuan($rp['sumber_pengajuan']) }}</p>
            </div>
            {!! badge_status($rp['status']) !!}
          </a>
        @endforeach
      </div>
    @endif
  </section>
</div>
@endsection
