@extends('layouts.dash')
@section('isi')
@php $v = fn (string $k) => old($k, $l[$k]); @endphp
<a href="{{ url('pegawai/layanan') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Semua layanan</a>

<form method="post" action="{{ url('pegawai/layanan-form') }}" class="mt-4 grid gap-6 xl:grid-cols-[1fr_380px]" data-form novalidate>
  @csrf<input type="hidden" name="id" value="{{ $id }}">
  <div class="space-y-6">
    <section class="{{ KELAS_KARTU }} grid gap-4 sm:grid-cols-2">
      <div class="sm:col-span-2"><label class="{{ KELAS_LABEL }}">Nama layanan</label><input name="nama" required maxlength="120" value="{{ $v('nama') }}" placeholder="Surat Keterangan ..." class="{{ KELAS_INPUT }}"></div>
      <div class="sm:col-span-2"><label class="{{ KELAS_LABEL }}">Keterangan singkat</label><input name="ringkas" maxlength="255" value="{{ $v('ringkas') }}" placeholder="Untuk keperluan ..." class="{{ KELAS_INPUT }}"></div>
      <div><label class="{{ KELAS_LABEL }}">Seksi</label>
        <select name="seksi" class="{{ KELAS_INPUT }}">@foreach (daftar_seksi() as $k => $nm)<option value="{{ $k }}" {{ $v('seksi') === $k ? 'selected' : '' }}>{{ $nm }}</option>@endforeach</select></div>
      <div><label class="{{ KELAS_LABEL }}">Jenis surat</label>
        <select name="jenis" class="{{ KELAS_INPUT }}">@foreach (JENIS_SURAT as $k => $nm)<option value="{{ $k }}" {{ $v('jenis') === $k ? 'selected' : '' }}>{{ $nm }}</option>@endforeach</select></div>
      <div class="sm:col-span-2"><label class="{{ KELAS_LABEL }}">Ikut ditandatangani "Mengetahui" <span class="font-normal text-slate-400">(opsional)</span></label><input name="mengetahui" maxlength="100" value="{{ $v('mengetahui') }}" placeholder="Contoh: CAMAT BANGKALAN" class="{{ KELAS_INPUT }}"><p class="mt-1 text-xs text-slate-400">Kosongkan kalau cukup ditandatangani Lurah. Lebih dari satu pejabat pisahkan dengan titik koma, contoh: KOMANDAN KORAMIL 0829-01/KOTA; CAMAT BANGKALAN</p></div>
      <div><label class="{{ KELAS_LABEL }}">Kode klasifikasi surat</label><input name="kode_surat" maxlength="20" value="{{ $v('kode_surat') }}" class="{{ KELAS_INPUT }}"><p class="mt-1 text-xs text-slate-400">Bagian awal nomor surat, contoh 470 atau 503.</p></div>
      <div><label class="{{ KELAS_LABEL }}">Urutan tampil</label><input type="number" name="urutan" value="{{ (int) $v('urutan') }}" class="{{ KELAS_INPUT }}"></div>
      <div class="sm:col-span-2">
        <p class="{{ KELAS_LABEL }}">Ikon</p>
        <div class="flex flex-wrap gap-2">
          @foreach (IKON_LAYANAN as $nama => $path)
            <label class="cursor-pointer">
              <input type="radio" name="ikon" value="{{ $path }}" {{ $v('ikon') === $path ? 'checked' : '' }} class="peer sr-only">
              <span class="grid h-12 w-12 place-items-center rounded-xl border-2 border-slate-200 text-slate-500 peer-checked:border-biru-600 peer-checked:bg-biru-50 peer-checked:text-biru-700" title="{{ $nama }}">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
              </span>
            </label>
          @endforeach
        </div>
      </div>
      <label class="flex items-center gap-3 text-sm font-semibold text-slate-700 sm:col-span-2"><input type="checkbox" name="aktif" value="1" {{ $v('aktif') ? 'checked' : '' }} class="h-4 w-4 accent-biru-600"> Aktif (bisa dipilih warga)</label>
    </section>

    <section class="{{ KELAS_KARTU }}">
      <label class="{{ KELAS_LABEL }}">Syarat berkas <span class="font-normal text-slate-400">— satu per baris, tambahkan "(opsional)" kalau tidak wajib, atau "(dibawa saat pengambilan)" untuk barang yang tidak diunggah (mis. materai)</span></label>
      <textarea name="syarat" rows="6" class="{{ KELAS_INPUT }} font-mono text-[13px]">{{ $v('syarat') }}</textarea>
    </section>

    <section class="{{ KELAS_KARTU }}">
      <label class="{{ KELAS_LABEL }}">Isian khusus <span class="font-normal text-slate-400">— satu per baris: <code>kode | Label | tipe | wajib/opsional</code></span></label>
      <textarea name="isian" rows="8" placeholder="nama_usaha | Nama usaha | text | wajib" class="{{ KELAS_INPUT }} font-mono text-[13px]">{{ $v('isian') }}</textarea>
      <p class="mt-2 text-xs text-slate-500">Tipe: <code>text</code>, <code>textarea</code>, <code>date</code>, <code>number</code>, <code>select:Pilihan A,Pilihan B</code>, <code>ahli_waris</code> (daftar ahli waris yang bisa ditambah barisnya). Kode hanya huruf kecil, angka, dan garis bawah.</p>
    </section>

    <section class="{{ KELAS_KARTU }}">
      <label class="{{ KELAS_LABEL }}">Kalimat isi surat <span class="font-normal text-slate-400">— satu paragraf per baris</span></label>
      <textarea name="template" rows="6" class="{{ KELAS_INPUT }} text-[13px] leading-relaxed">{{ $v('template') }}</textarea>
      <p class="mt-2 text-xs text-slate-500">Paragraf ini tampil setelah tabel data pemohon. Tulis <code>{kode_isian}</code> untuk memasukkan isian warga, dan <code>{tabel_ahli_waris}</code> sendirian di satu baris untuk tabel ahli waris. Isian berkode <code>saksi_1</code> dan <code>saksi_2</code> otomatis dicetak sebagai tanda tangan saksi.</p>
    </section>
  </div>

  <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
    <section class="{{ KELAS_KARTU }} text-sm">
      <h2 class="font-bold text-biru-950">Kode yang bisa dipakai</h2>
      <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Data pemohon</p>
      <div class="mt-1 flex flex-wrap gap-1">
        @foreach (['nama', 'nik', 'tempat_tanggal_lahir', 'jenis_kelamin', 'agama', 'pekerjaan', 'alamat_lengkap', 'keperluan', 'nama_kelurahan', 'wilayah'] as $k)
          <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ '{' . $k . '}' }}</code>
        @endforeach
      </div>
      <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Isian khusus layanan ini</p>
      <div class="mt-1 flex flex-wrap gap-1">
        @foreach (parse_isian((string) $v('isian')) as $i)
          <code class="rounded bg-biru-50 px-1.5 py-0.5 text-xs text-biru-700">{{ '{' . ($i['tipe'] === 'ahli_waris' ? 'tabel_ahli_waris' : $i['kode']) . '}' }}</code>
        @endforeach
      </div>
      <p class="mt-3 text-xs text-slate-500">Surat otomatis memuat kop, nomor, tabel data pemohon, kalimat penutup, dan tanda tangan Lurah.</p>
    </section>
    <button data-submit class="{{ KELAS_TOMBOL }} w-full">Simpan layanan</button>
  </aside>
</form>
@endsection
