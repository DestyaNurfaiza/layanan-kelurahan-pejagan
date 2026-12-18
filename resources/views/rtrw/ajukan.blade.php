@extends('layouts.dash')
@section('isi')
@if (!$warga)
  <!-- ================= TAHAP 1: PILIH WARGA ================= -->
  <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <div>
      <h1 class="text-2xl font-extrabold text-biru-950">Ajukan Surat Atas Nama Warga</h1>
      <p class="mt-1 text-sm text-slate-600">Tahap 1 dari 3: Pilih warga di wilayah Anda yang akan mengajukan surat.</p>
    </div>
    <a href="{{ url('rtrw/warga/form?lanjut_ajukan=1') }}" class="{{ KELAS_TOMBOL }} shrink-0">+ Tambah Warga Baru</a>
  </div>

  <form class="mt-5 flex flex-col gap-3 sm:flex-row" action="{{ url('rtrw/ajukan') }}">
    <input name="cari" value="{{ $cari }}" maxlength="100" placeholder="Cari nama atau NIK warga…" class="{{ KELAS_INPUT }} sm:max-w-sm">
    <button class="{{ KELAS_TOMBOL }}">Cari Warga</button>
  </form>

  <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    @if (!$daftarWarga)
      <div class="p-10 text-center text-sm text-slate-500">
        Warga tidak ditemukan pada wilayah Anda.<br>
        <a href="{{ url('rtrw/warga/form?lanjut_ajukan=1') }}" class="mt-2 inline-block font-semibold text-biru-700 hover:underline">+ Tambah data warga baru</a>
      </div>
    @else
      <div class="divide-y divide-slate-100">
        @foreach ($daftarWarga as $w)
          <div class="flex flex-col justify-between gap-3 p-4 hover:bg-biru-50/40 sm:flex-row sm:items-center">
            <div>
              <p class="font-semibold text-slate-800">{{ $w['nama'] }}</p>
              <p class="text-xs text-slate-500">NIK: <span class="font-mono">{{ $w['nik'] ?? '-' }}</span> · RT {{ $w['rt'] ?? '-' }} / RW {{ $w['rw'] ?? '-' }} · {{ $w['alamat'] ?? '-' }}</p>
            </div>
            <a href="{{ url('rtrw/ajukan?warga=' . $w['id']) }}" class="{{ KELAS_TOMBOL }} shrink-0 !py-2 text-xs">Pilih Warga &rarr;</a>
          </div>
        @endforeach
      </div>
    @endif
  </section>

@elseif (!$layanan)
  <!-- ================= TAHAP 2: PILIH JENIS SURAT ================= -->
  <a href="{{ url('rtrw/ajukan') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Ganti warga</a>
  <h1 class="mt-2 text-2xl font-extrabold text-biru-950">Pilih Jenis Surat</h1>
  <p class="mt-1 text-sm text-slate-600">Tahap 2 dari 3: Mengajukan surat untuk <b>{{ $warga['nama'] }}</b> (NIK <span class="font-mono">{{ $warga['nik'] ?? '-' }}</span> · RT {{ $warga['rt'] ?? '-' }} / RW {{ $warga['rw'] ?? '-' }}).</p>

  @foreach (layanan_per_seksi($daftarLayanan) as $kunciSeksi => $isiSeksi)
    <h2 class="mt-8 flex items-center gap-3 text-sm font-bold uppercase tracking-wider text-biru-700">{{ nama_seksi($kunciSeksi) }} <span class="h-px flex-1 bg-biru-100"></span></h2>
    <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      @foreach ($isiSeksi as $l)
        <a href="{{ url('rtrw/ajukan?warga=' . $warga['id'] . '&layanan=' . $l['id']) }}" class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-6 transition hover:-translate-y-1 hover:border-biru-300 hover:shadow-xl">
          <span class="grid h-12 w-12 place-items-center rounded-xl bg-gradient-to-br from-biru-500 to-biru-800 text-white">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $l['ikon'] }}"/></svg>
          </span>
          <h3 class="mt-4 font-bold text-biru-950">{{ $l['nama'] }}</h3>
          <p class="mt-1 text-sm text-slate-500">{{ $l['ringkas'] }}</p>
          <p class="mt-3 text-xs text-slate-400">{{ count(syarat_unggah($l['syarat'])) }} berkas persyaratan</p>
          <span class="mt-auto pt-4 text-sm font-bold text-biru-700">Pilih &rarr;</span>
        </a>
      @endforeach
    </div>
  @endforeach

@else
  <!-- ================= TAHAP 3 & 4: FORMULIR PENGAJUAN ================= -->
  <a href="{{ url($edit ? 'rtrw/detail?id=' . $edit['id'] : 'rtrw/ajukan?warga=' . $warga['id']) }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; {{ $edit ? 'Kembali ke detail' : 'Pilih jenis surat lain' }}</a>
  <h1 class="mt-3 text-2xl font-extrabold text-biru-950">{{ $edit ? 'Perbaiki: ' : '' }}{{ $layanan['nama'] }}</h1>
  @include('partials.info-nikah')
  <p class="mt-1 text-sm text-slate-600">{{ $layanan['ringkas'] }}</p>
  <p class="mt-2 flex flex-wrap items-center gap-2 text-xs">
    <span class="rounded-full bg-biru-50 px-2.5 py-1 font-semibold text-biru-700">{{ nama_seksi($layanan['seksi'] ?? null) }}</span>
    <span class="rounded-full bg-sky-50 px-2.5 py-1 font-semibold text-sky-700">Pemohon: {{ $warga['nama'] }}</span>
    @if (($layanan['jenis'] ?? '') === 'pernyataan')<span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-600">Ditandatangani pemohon di atas materai</span>@endif
    @if ($formulir = formulir_layanan($layanan['slug'] ?? null))<a href="{{ asset($formulir) }}" target="_blank" rel="noopener" class="rounded-full bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 hover:underline">⬇ Unduh formulir kosong</a>@endif
  </p>

  @if ($edit && $edit['catatan'])
    <div class="mt-5 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-900">
      <p class="font-bold">Catatan dari petugas:</p>
      <p class="mt-1 whitespace-pre-line">{{ $edit['catatan'] }}</p>
    </div>
  @endif

  <form method="post" action="{{ url('rtrw/ajukan') }}" enctype="multipart/form-data" class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" data-form novalidate
        data-draft-save-url="{{ route('draft.save') }}"
        data-draft-delete-url="{{ route('draft.delete') }}"
        data-draft-upload-url="{{ route('draft.upload', ['syarat' => '__SYARAT__']) }}"
        data-draft-preview-url="{{ route('draft.preview') }}"
        data-pemohon-id="{{ (int) $warga['id'] }}">
    @csrf
    @if ($edit)
      <input type="hidden" name="edit" value="{{ (int) $edit['id'] }}">
    @else
      <input type="hidden" name="warga" value="{{ (int) $warga['id'] }}">
      <input type="hidden" name="layanan" value="{{ (int) $layanan['id'] }}">
    @endif
    <input type="hidden" name="draft_id" id="draft-id" value="{{ $draft->id ?? '' }}">

    <div class="space-y-6">
      <!-- 1. Data Surat -->
      <section class="{{ KELAS_KARTU }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="flex items-center gap-2 font-bold text-biru-950"><span class="grid h-7 w-7 place-items-center rounded-full bg-biru-600 text-xs text-white">1</span> Data surat</h2>
          <span id="draft-status" class="text-xs text-slate-500">{{ $draft ? 'Draft tersimpan otomatis' : '' }}</span>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label for="keperluan" class="{{ KELAS_LABEL }}">Keperluan surat <span class="text-red-500">*</span></label>
            <input id="keperluan" name="keperluan" required maxlength="255" value="{{ is_string($keperluan) ? $keperluan : '' }}" placeholder="Contoh: pengajuan KUR di Bank BRI" class="{{ KELAS_INPUT }}">
          </div>
          @foreach ($defIsian as $d){!! input_isian($d, $nilaiIsian[$d['kode']] ?? '') !!}@endforeach
        </div>
      </section>

      <!-- 2. Berkas Persyaratan -->
      <section class="{{ KELAS_KARTU }}">
        <h2 class="flex items-center gap-2 font-bold text-biru-950"><span class="grid h-7 w-7 place-items-center rounded-full bg-biru-600 text-xs text-white">2</span> Unggah berkas persyaratan</h2>
        <p class="mt-1 text-sm text-slate-500">Foto atau scan yang jelas. Format JPG, PNG, atau PDF, maksimal {{ kel('upload_maks_mb') }} MB per berkas.</p>
        <div class="mt-4 divide-y divide-slate-100">
          @foreach ($defSyarat as $i => $s)
            @if (!$s['unggah'])
              <div class="flex items-center justify-between gap-3 py-3">
                <p class="text-sm font-semibold text-slate-800">{{ trim(preg_replace('/\(dibawa[^)]*\)/i', '', $s['label'])) }}</p>
                <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Dibawa saat pengambilan</span>
              </div>
              @continue
            @endif
            @php
              $ada = $berkasLama[$s['label']] ?? null;
              $draftFile = $draftFiles[$s['label']] ?? null;
            @endphp
            <div class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between" data-syarat="{{ $s['label'] }}">
              <div>
                <p class="text-sm font-semibold text-slate-800">{{ $s['label'] }}@if ($s['wajib']) <span class="text-red-500">*</span>@endif</p>
                @if ($ada)
                  <a href="{{ url('berkas?id=' . $ada['id']) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-biru-700 hover:underline">Berkas sekarang: {{ $ada['nama_asli'] }}</a>
                  <span class="text-xs text-slate-400">· pilih file baru untuk mengganti</span>
                @endif
                <span class="block text-xs {{ $draftFile ? 'font-semibold text-emerald-700' : 'text-slate-400' }}" data-nama-file="berkas-{{ $i }}">
                  @if ($draftFile)
                    ✓ {{ $draftFile['nama_asli'] }}
                    @if ($draft)
                      · <a href="{{ route('draft.preview', ['draft_id' => $draft->id, 'syarat' => $s['label']]) }}" target="_blank" rel="noopener" class="text-biru-700 underline">Lihat</a>
                    @endif
                  @elseif (!$ada)
                    Belum ada file
                  @endif
                </span>
                @if ($draftFile && $draft)
                  <button type="button" data-draft-delete="1" data-syarat-hapus="{{ $s['label'] }}" data-input-id="berkas-{{ $i }}" class="mt-1 text-xs font-semibold text-red-600 underline">Hapus berkas draft</button>
                @endif
              </div>
              <label class="{{ KELAS_TOMBOL_GARIS }} shrink-0 cursor-pointer !py-1.5 text-xs">
                <input type="file" id="berkas-{{ $i }}" name="berkas[{{ $i }}]" accept=".jpg,.jpeg,.png,.pdf" data-maks-mb="{{ kel('upload_maks_mb') }}" class="sr-only">
                {{ $ada || $draftFile ? 'Ganti file' : 'Pilih file' }}
              </label>
            </div>
          @endforeach
        </div>
      </section>
    </div>

    <!-- Samping: Identitas Pemohon + Konfirmasi -->
    <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
      <section class="{{ KELAS_KARTU }}">
        <div class="flex items-center justify-between">
          <h2 class="font-bold text-biru-950">Data pemohon (Warga)</h2>
          <a href="{{ url('rtrw/warga/form?id=' . $warga['id'] . '&lanjut_ajukan=1') }}" class="text-xs font-semibold text-biru-700 hover:underline">Ubah</a>
        </div>
        <dl class="mt-3 space-y-2 text-sm">
          @foreach (FIELD_PEMOHON as $k => $label)
            <div><dt class="text-xs text-slate-400">{{ $label }}</dt><dd class="font-medium text-slate-800">{{ $pemohon[$k] ?? '-' }}</dd></div>
          @endforeach
        </dl>
      </section>
      <section class="{{ KELAS_KARTU }}">
        <label class="flex items-start gap-3 text-sm text-slate-600">
          <input type="checkbox" name="setuju" value="1" class="mt-0.5 h-4 w-4 accent-biru-600">
          <span>Saya menyatakan warga bersangkutan telah memberikan izin kepada {{ label_role($u['role']) }} untuk membantu pengajuan surat ini, dan data serta berkas yang dikirim benar.</span>
        </label>
        <button data-submit class="{{ KELAS_TOMBOL }} mt-4 w-full">{{ $edit ? 'Kirim Perbaikan' : 'Ajukan ke Kelurahan' }}</button>
      </section>
    </aside>
  </form>
@endif
@endsection
