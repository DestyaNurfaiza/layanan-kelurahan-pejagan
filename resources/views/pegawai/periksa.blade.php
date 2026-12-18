@extends('layouts.dash')
@section('isi')
<a href="{{ url('pegawai/pengajuan') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Daftar pengajuan</a>
<div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">{{ $p['nama_layanan'] }}</h1>
    <p class="mt-1 text-sm text-slate-500"><span class="font-mono font-semibold text-slate-700">{{ $p['kode'] }}</span> · diajukan {{ tanggal_indo($p['diajukan_at'], true) }}{{ $p['nama_petugas'] ? ' · petugas: ' . $p['nama_petugas'] : '' }}</p>
    <p class="mt-2 flex flex-wrap gap-2 text-xs">
      <span class="rounded-full bg-biru-50 px-2.5 py-1 font-semibold text-biru-700">{{ nama_seksi($p['seksi']) }}</span>
      {!! badge_sumber_pengajuan($p['sumber_pengajuan'] ?? 'mandiri') !!}
      @if (($p['sumber_pengajuan'] ?? 'mandiri') !== 'mandiri' && !empty($p['nama_penginput']))
        <span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-700">Diajukan oleh: {{ $p['nama_penginput'] }} (RT {{ $p['rt_pengajuan'] ?? '-' }} / RW {{ $p['rw_pengajuan'] ?? '-' }})</span>
      @endif
      @if ($p['jenis'] === 'pernyataan')<span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-600">Surat pernyataan</span>@endif
      @if ($p['mengetahui'])<span class="rounded-full bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700">Perlu tanda tangan {{ implode(' & ', array_map(fn ($j) => ucwords(strtolower($j)), daftar_mengetahui($p['mengetahui']))) }}</span>@endif
    </p>
  </div>
  {!! badge_status($p['status']) !!}
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
  <div class="space-y-6">
    <!-- Pemohon -->
    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Data pemohon</h2>
      <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
        @foreach (FIELD_PEMOHON as $k => $label)
          <div><dt class="text-xs text-slate-400">{{ $label }}</dt><dd class="font-medium text-slate-800">{{ $p['pemohon'][$k] ?? '-' }}</dd></div>
        @endforeach
        <div><dt class="text-xs text-slate-400">Kontak</dt><dd class="font-medium text-slate-800">{{ $p['pemohon']['no_hp'] ?? '-' }} · {{ $p['email_warga'] ?: 'Tidak ada email' }}</dd></div>
      </dl>
    </section>

    <!-- Data surat -->
    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Data surat</h2>
      <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
        <div class="sm:col-span-2"><dt class="text-xs text-slate-400">Keperluan</dt><dd class="font-medium">{{ $p['keperluan'] }}</dd></div>
        @foreach ($defIsian as $d)
          @continue($d['tipe'] === 'ahli_waris')
          <div><dt class="text-xs text-slate-400">{{ $d['label'] }}</dt><dd class="font-medium">{{ nilai_isian($d, $p['isian']) }}</dd></div>
        @endforeach
        @if ($p['nomor_surat'])<div><dt class="text-xs text-slate-400">Nomor surat</dt><dd class="font-mono font-semibold">{{ $p['nomor_surat'] }}</dd></div>@endif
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
        <div class="mt-2 overflow-x-auto rounded-xl border border-slate-100">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="px-3 py-2">No</th><th class="px-3">Nama</th><th class="px-3">Hubungan</th><th class="px-3">Tempat, tgl lahir</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
              @foreach ((is_array($p['isian'][$d['kode']] ?? null) ? $p['isian'][$d['kode']] : []) as $n => $r)
                <tr><td class="px-3 py-2">{{ $n + 1 }}</td><td class="px-3 font-medium">{{ $r['nama'] ?? '' }}</td><td class="px-3">{{ $r['hubungan'] ?? '' }}</td><td class="px-3">{{ trim(($r['tempat_lahir'] ?? '') . ', ' . (($r['tanggal_lahir'] ?? '') ? tanggal_indo($r['tanggal_lahir']) : ''), ', ') ?: '-' }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endforeach
    </section>

    <!-- Berkas -->
    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Berkas persyaratan</h2>
      @php $terunggah = array_column($berkas, null, 'syarat'); @endphp
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach (parse_syarat($p['syarat_layanan']) as $s)
          @php $b = $terunggah[$s['label']] ?? null; @endphp
          <div class="overflow-hidden rounded-xl border {{ $b ? 'border-slate-200' : ($s['wajib'] ? 'border-red-200 bg-red-50' : 'border-dashed border-slate-200') }}">
            @if ($b && str_starts_with($b['mime'], 'image/'))
              <a href="{{ url('berkas?id=' . $b['id']) }}" target="_blank" rel="noopener" class="block bg-slate-100">
                <img src="{{ url('berkas?id=' . $b['id']) }}" alt="{{ $s['label'] }}" class="h-40 w-full object-contain" loading="lazy">
              </a>
            @elseif ($b)
              <a href="{{ url('berkas?id=' . $b['id']) }}" target="_blank" rel="noopener" class="grid h-40 place-items-center bg-slate-100 text-sm font-bold text-red-600">PDF · buka</a>
            @endif
            <div class="p-3 text-sm">
              <p class="font-semibold text-slate-800">{{ $s['label'] }}</p>
              @if ($b)
                <p class="text-xs text-slate-400">{{ $b['nama_asli'] }} · {{ ukuran_file((int) $b['ukuran']) }} · <a href="{{ url('berkas?id=' . $b['id'] . '&unduh=1') }}" class="font-semibold text-biru-700 hover:underline">Unduh</a></p>
              @else
                <p class="text-xs {{ $s['wajib'] ? 'font-semibold text-red-600' : ($s['unggah'] ? 'text-slate-400' : 'font-semibold text-amber-700') }}">{{ $s['wajib'] ? 'Tidak ada (wajib)' : ($s['unggah'] ? 'Tidak diunggah (opsional)' : 'Dibawa pemohon saat pengambilan — periksa di kantor') }}</p>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </section>
  </div>

  <!-- ============ Samping: aksi + riwayat ============ -->
  <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Tindakan</h2>

      @if ($p['status'] === 'diperiksa')
        <p class="mt-1 text-sm text-slate-500">Periksa data dan berkas, lalu pilih tindakan.</p>
        <form method="post" action="{{ url('pegawai/periksa') }}" class="mt-4" data-konfirmasi="Setujui pengajuan ini dengan nomor surat yang diisi?">
          @csrf<input type="hidden" name="id" value="{{ $id }}"><input type="hidden" name="aksi" value="setujui">
          <label for="nomor_surat" class="{{ KELAS_LABEL }}">Nomor surat</label>
          <input id="nomor_surat" name="nomor_surat" required maxlength="60" value="{{ old('nomor_surat') }}" class="{{ KELAS_INPUT }}">
          <p class="mt-1 text-xs text-slate-500">Isi sesuai penomoran surat pada seksi yang menangani.</p>
          <button class="{{ KELAS_TOMBOL }} mt-3 w-full !bg-emerald-600 hover:!bg-emerald-700">✓ Setujui pengajuan</button>
        </form>
        <div class="mt-2 grid grid-cols-2 gap-2">
          <button type="button" data-pilih-aksi="perbaikan" class="rounded-xl border-2 border-orange-300 px-3 py-2 text-sm font-semibold text-orange-700 hover:bg-orange-50">Minta perbaikan</button>
          <button type="button" data-pilih-aksi="tolak" class="rounded-xl border-2 border-red-300 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Tolak</button>
        </div>
        @foreach (['perbaikan' => ['Catatan perbaikan untuk warga', 'Contoh: Foto KTP buram, mohon unggah ulang yang lebih jelas.', 'Kirim permintaan perbaikan', 'bg-orange-600 hover:bg-orange-700'],
                   'tolak'     => ['Alasan penolakan', 'Contoh: Pemohon bukan warga ' . kel('nama') . '.', 'Tolak pengajuan', 'bg-red-600 hover:bg-red-700']] as $a => [$lbl, $ph, $tbl, $wrn])
          <form method="post" action="{{ url('pegawai/periksa') }}" class="mt-3 hidden" data-panel-aksi="{{ $a }}">
            @csrf<input type="hidden" name="id" value="{{ $id }}"><input type="hidden" name="aksi" value="{{ $a }}">
            <label class="{{ KELAS_LABEL }}">{{ $lbl }}</label>
            <textarea name="catatan" rows="4" maxlength="2000" placeholder="{{ $ph }}" class="{{ KELAS_INPUT }}"></textarea>
            <button class="mt-2 w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-white {{ $wrn }}">{{ $tbl }}</button>
          </form>
        @endforeach

      @elseif ($p['status'] === 'perbaikan')
        <p class="mt-2 text-sm text-slate-600">Menunggu warga memperbaiki pengajuan.</p>
        <p class="mt-2 whitespace-pre-line rounded-xl bg-orange-50 p-3 text-sm text-orange-900">{{ $p['catatan'] }}</p>

      @elseif ($p['status'] === 'ditolak')
        <p class="mt-2 whitespace-pre-line rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $p['catatan'] }}</p>

      @elseif ($p['status'] === 'menunggu_ttd')
        <ol class="mt-3 space-y-3 text-sm text-slate-600">
          <li><b>1.</b> Cetak surat, bawa ke Lurah untuk ditandatangani dan distempel.</li>
          <li><b>2.</b> Setelah ditandatangani, tandai siap diambil.</li>
        </ol>
        <a href="{{ url('pegawai/cetak?id=' . $id) }}" target="_blank" rel="noopener" class="{{ KELAS_TOMBOL }} mt-4 w-full">🖨 Cetak surat</a>
        <form method="post" action="{{ url('pegawai/periksa') }}" class="mt-2" data-konfirmasi="Surat sudah ditandatangani Lurah dan siap diambil warga?">
          @csrf<input type="hidden" name="id" value="{{ $id }}"><input type="hidden" name="aksi" value="ttd">
          <button class="{{ KELAS_TOMBOL_GARIS }} w-full">Sudah ditandatangani → Siap diambil</button>
        </form>

      @elseif ($p['status'] === 'siap_diambil')
        <p class="mt-2 text-sm text-slate-600">Serahkan surat setelah mencocokkan KTP asli pemohon dengan data di atas.</p>
        <form method="post" action="{{ url('pegawai/periksa') }}" class="mt-4" data-konfirmasi="Surat sudah diambil pemohon?">
          @csrf<input type="hidden" name="id" value="{{ $id }}"><input type="hidden" name="aksi" value="diambil">
          <button class="{{ KELAS_TOMBOL }} w-full !bg-emerald-600 hover:!bg-emerald-700">✓ Surat sudah diambil</button>
        </form>

      @elseif ($p['status'] === 'selesai')
        <p class="mt-2 text-sm text-slate-600">Selesai pada {{ tanggal_indo($p['selesai_at'], true) }}.</p>
      @endif

      @if ($bisaCetak && $p['status'] !== 'menunggu_ttd')
        <a href="{{ url('pegawai/cetak?id=' . $id) }}" target="_blank" rel="noopener" class="mt-3 block text-center text-sm font-semibold text-biru-700 hover:underline">Cetak ulang surat</a>
      @endif
    </section>

    <section class="{{ KELAS_KARTU }}">
      <h2 class="font-bold text-biru-950">Riwayat</h2>
      <ol class="relative mt-4 space-y-4 border-l-2 border-slate-100 pl-5">
        @foreach (array_reverse($riwayat) as $r)
          <li class="relative">
            <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full bg-biru-500 ring-4 ring-white"></span>
            <p class="text-sm font-semibold text-slate-800">{{ label_status($r['status']) }}</p>
            <p class="text-xs text-slate-400">{{ tanggal_indo($r['created_at'], true) }}{{ $r['nama_oleh'] ? ' · ' . $r['nama_oleh'] : '' }}</p>
            @if ($r['catatan'])<p class="mt-1 whitespace-pre-line text-xs text-slate-600">{{ $r['catatan'] }}</p>@endif
          </li>
        @endforeach
      </ol>
    </section>
  </aside>
</div>
@endsection
