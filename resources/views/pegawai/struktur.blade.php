@extends('layouts.dash')
@section('isi')
<div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">Struktur Organisasi</h1>
    <p class="mt-1 text-sm text-slate-500">Kelola data perangkat kelurahan, foto, unit kerja, serta jabatan rangkap.</p>
  </div>
  <a href="{{ url('struktur') }}" target="_blank" rel="noopener" class="{{ KELAS_TOMBOL_GARIS }} shrink-0">👁 Preview Halaman Publik</a>
</div>

<!-- Statistik Pegawai (Individu Unik Aktif) -->
<div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs text-slate-500">Total Individu</p>
    <p class="mt-1 text-2xl font-extrabold text-biru-950">{{ $statistik['total_individu'] }}</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs text-slate-500">PNS</p>
    <p class="mt-1 text-2xl font-extrabold text-biru-700">{{ $statistik['pns'] }}</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs text-slate-500">PPPK PW</p>
    <p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ $statistik['pppk_pw'] }}</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs text-slate-500">Penugasan Jabatan</p>
    <p class="mt-1 text-2xl font-extrabold text-indigo-700">{{ $statistik['total_penugasan'] }}</p>
  </div>
  <div class="rounded-2xl border border-slate-200 bg-white p-4">
    <p class="text-xs text-slate-500">Jabatan Rangkap</p>
    <p class="mt-1 text-2xl font-extrabold text-amber-700">{{ $statistik['jabatan_rangkap'] }}</p>
  </div>
</div>

@if ($ubah)
  <div class="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-biru-200 bg-biru-50 px-4 py-3 text-sm text-biru-900">
    <span>Sedang mengedit: <b>{{ $ubah['nama'] }}</b> ({{ $ubah['jabatan'] }})</span>
    <a href="{{ url('pegawai/struktur') }}" class="font-semibold text-biru-700 hover:underline">Tutup / Tambah Baru</a>
  </div>
@endif

<div class="grid gap-6 lg:grid-cols-[1fr_390px]">
  <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <form method="get" action="{{ url('pegawai/struktur') }}" class="flex flex-wrap gap-2 border-b border-slate-100 p-4">
      <input name="cari" value="{{ $cari }}" maxlength="100" placeholder="Cari nama, jabatan, atau NIP…" class="{{ KELAS_INPUT }} sm:max-w-xs">
      <select name="unit" class="{{ KELAS_INPUT }} sm:w-48">
        <option value="">Semua unit kerja</option>
        @foreach (UNIT_KERJA_PEJABAT as $uk => $ul)
          <option value="{{ $uk }}" {{ $filterUnit === $uk ? 'selected' : '' }}>{{ $ul }}</option>
        @endforeach
      </select>
      <select name="status" class="{{ KELAS_INPUT }} sm:w-36">
        <option value="">Semua status</option>
        @foreach (STATUS_KEPEGAWAIAN as $st)
          <option value="{{ $st }}" {{ $filterStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
        @endforeach
      </select>
      <button class="{{ KELAS_TOMBOL }}">Saring</button>
    </form>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-5 py-3">Pegawai</th>
            <th class="px-3">Unit &amp; Jabatan</th>
            <th class="px-3">Kepegawaian</th>
            <th class="px-5"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($daftar as $p)
            <tr class="{{ $id === (int) $p['id'] ? 'bg-biru-50' : '' }} {{ empty($p['aktif']) ? 'opacity-60' : '' }}">
              <td class="px-5 py-3">
                <div class="flex items-center gap-3">
                  <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-full bg-biru-100 text-xs font-bold text-biru-700">
                    @if (gambar_publik_ada($p['foto'] ?? null))
                      <img src="{{ asset($p['foto']) }}?v={{ @filemtime(public_path($p['foto'])) ?: 1 }}" class="h-full w-full object-cover object-top" loading="lazy" alt="">
                    @else
                      {{ inisial($p['nama']) }}
                    @endif
                  </span>
                  <div class="min-w-0">
                    <span class="block font-semibold text-slate-800">{{ $p['nama'] }}</span>
                    <span class="block text-xs text-slate-500">{{ $p['nip'] ? 'NIP. ' . preg_replace('/^NIP\.?\s*/i', '', $p['nip']) : 'NIP belum diisi' }}</span>
                    @if (!empty($p['catatan_verifikasi']))
                      <span class="mt-0.5 block text-[11px] text-amber-700">⚠ {{ $p['catatan_verifikasi'] }}</span>
                    @endif
                  </div>
                </div>
              </td>
              <td class="px-3">
                <span class="block font-medium text-slate-800">{{ $p['jabatan'] }}</span>
                <span class="text-xs text-slate-500">{{ UNIT_KERJA_PEJABAT[$p['unit_kerja'] ?? ''] ?? '-' }} · {{ TINGKAT_PEJABAT[$p['tingkat']] ?? '-' }}</span>
                @if (!empty($p['jabatan_rangkap']))
                  @foreach ($p['jabatan_rangkap'] as $jr)
                    <span class="mt-1 inline-block rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-amber-200">+ {{ $jr['jabatan'] }}</span>
                  @endforeach
                @endif
              </td>
              <td class="px-3">
                <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ ($p['status_kepegawaian'] ?? 'PNS') === 'PNS' ? 'bg-biru-50 text-biru-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $p['status_kepegawaian'] ?? 'PNS' }}</span>
                @if (empty($p['aktif']))<span class="mt-1 block text-[11px] font-semibold text-red-600">Nonaktif</span>@endif
              </td>
              <td class="px-5 text-right">
                <a href="{{ url('pegawai/struktur?id=' . $p['id']) }}#panel-edit-struktur" class="inline-block rounded-lg bg-biru-50 px-3 py-1.5 text-xs font-semibold text-biru-700 hover:bg-biru-100">Ubah</a>
              </td>
            </tr>
          @endforeach
          @if (!$daftar)<tr><td colspan="4" class="p-8 text-center text-slate-500">Tidak ada data pegawai.</td></tr>@endif
        </tbody>
      </table>
    </div>
  </section>

  <div id="panel-edit-struktur" class="space-y-5 self-start {{ $ubah ? 'order-first lg:order-none' : '' }} lg:sticky lg:top-24">
    <section class="{{ KELAS_KARTU }}">
      <div class="flex items-center justify-between">
        <h2 class="font-bold text-biru-950">{{ $ubah ? 'Ubah Data Pegawai' : 'Tambah Pegawai' }}</h2>
        @if ($ubah)
          <a href="{{ url('pegawai/struktur') }}" class="text-xs font-semibold text-slate-500 hover:underline">Batal</a>
        @endif
      </div>
      <form method="post" action="{{ url('pegawai/struktur') }}" enctype="multipart/form-data" class="mt-4 space-y-3" data-form>
        @if ($errors->any())
          <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">
            <b>Periksa kembali formulir:</b>
            <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
          </div>
        @endif
        @csrf
        <input type="hidden" name="id" value="{{ $ubah ? $id : 0 }}">

        <div>
          <label class="{{ KELAS_LABEL }}" for="nama">Nama lengkap &amp; gelar <span class="text-red-500">*</span></label>
          <input id="nama" name="nama" required maxlength="100" value="{{ old('nama', $form['nama']) }}" class="{{ KELAS_INPUT }}">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="{{ KELAS_LABEL }}" for="status_kepegawaian">Status</label>
            @php $valSt = old('status_kepegawaian', $form['status_kepegawaian'] ?? 'PNS'); @endphp
            <select id="status_kepegawaian" name="status_kepegawaian" class="{{ KELAS_INPUT }}">
              @foreach (STATUS_KEPEGAWAIAN as $st)
                <option value="{{ $st }}" {{ $valSt === $st ? 'selected' : '' }}>{{ $st }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="{{ KELAS_LABEL }}" for="tingkat">Tingkat</label>
            @php $valTkt = (int) old('tingkat', $form['tingkat']); @endphp
            <select id="tingkat" name="tingkat" class="{{ KELAS_INPUT }}">
              @foreach (TINGKAT_PEJABAT as $k => $l)
                <option value="{{ $k }}" {{ $valTkt === $k ? 'selected' : '' }}>{{ $l }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div>
          <label class="{{ KELAS_LABEL }}" for="unit_kerja">Unit kerja utama</label>
          @php $valUnit = old('unit_kerja', $form['unit_kerja'] ?? ''); @endphp
          <select id="unit_kerja" name="unit_kerja" class="{{ KELAS_INPUT }}">
            @foreach (UNIT_KERJA_PEJABAT as $uk => $ul)
              <option value="{{ $uk }}" {{ $valUnit === $uk ? 'selected' : '' }}>{{ $ul }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="{{ KELAS_LABEL }}" for="jabatan">Jabatan utama <span class="text-red-500">*</span></label>
          <input id="jabatan" name="jabatan" required maxlength="100" value="{{ old('jabatan', $form['jabatan']) }}" placeholder="Contoh: Pengelola Data dan Informasi" class="{{ KELAS_INPUT }}">
          <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
            <input type="checkbox" name="is_plt" value="1" {{ old('is_plt', !empty($form['is_plt'])) ? 'checked' : '' }} class="h-4 w-4 accent-biru-600">
            <span>Status Plt. pada jabatan utama</span>
          </label>
        </div>

        <div>
          <label class="{{ KELAS_LABEL }}" for="nip">NIP <span class="text-xs font-normal text-slate-400">(opsional)</span></label>
          <input id="nip" name="nip" maxlength="40" value="{{ old('nip', $form['nip']) }}" placeholder="Masukkan NIP jika ada" class="{{ KELAS_INPUT }}">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="{{ KELAS_LABEL }}" for="pangkat">Pangkat</label>
            <input id="pangkat" name="pangkat" maxlength="60" value="{{ old('pangkat', $form['pangkat'] ?? '') }}" placeholder="Penata Tk. I" class="{{ KELAS_INPUT }}">
          </div>
          <div>
            <label class="{{ KELAS_LABEL }}" for="golongan">Golongan</label>
            <input id="golongan" name="golongan" maxlength="20" value="{{ old('golongan', $form['golongan'] ?? '') }}" placeholder="III/d" class="{{ KELAS_INPUT }}">
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3 items-end">
          <div>
            <label class="{{ KELAS_LABEL }}" for="urutan">Urutan tampil</label>
            <input id="urutan" type="number" name="urutan" value="{{ (int) old('urutan', $form['urutan']) }}" class="{{ KELAS_INPUT }}">
          </div>
          <label class="flex items-center gap-2 pb-2.5 text-sm font-medium text-slate-700">
            <input type="checkbox" name="aktif" value="1" {{ !isset($form['aktif']) || $form['aktif'] ? 'checked' : '' }} class="h-4 w-4 accent-biru-600">
            <span>Aktif tampil</span>
          </label>
        </div>

        <div>
          <p class="{{ KELAS_LABEL }}">Foto profil <span class="font-normal text-slate-400">(JPG/PNG/WebP, maks {{ kel('upload_maks_mb') }} MB)</span></p>
          <div class="mb-2 flex items-center gap-3">
            @if (gambar_publik_ada($form['foto'] ?? null))
              <img data-pratinjau="foto" src="{{ asset($form['foto']) }}?v={{ @filemtime(public_path($form['foto'])) ?: 1 }}" alt="{{ $form['nama'] }}" class="h-20 w-20 rounded-2xl object-cover object-top ring-2 ring-biru-100">
            @else
              <img data-pratinjau="foto" alt="" class="hidden h-20 w-20 rounded-2xl object-cover object-top ring-2 ring-biru-100">
              <span class="grid h-20 w-20 place-items-center rounded-2xl bg-biru-50 text-lg font-bold text-biru-700 ring-2 ring-biru-100">{{ $form['nama'] ? inisial($form['nama']) : '?' }}</span>
            @endif
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <label class="{{ KELAS_TOMBOL_GARIS }} cursor-pointer !py-1.5 text-xs">
              <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-maks-mb="{{ kel('upload_maks_mb') }}" class="sr-only">
              Pilih Foto
            </label>
            @if (gambar_publik_ada($form['foto'] ?? null))
              <label class="flex items-center gap-1.5 text-xs font-medium text-red-600">
                <input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat disimpan
              </label>
            @endif
          </div>
          <p class="mt-1 text-xs" data-nama-file="foto"></p>
        </div>

        <div class="flex gap-2 pt-1">
          <button data-submit class="{{ KELAS_TOMBOL }} flex-1">{{ $ubah ? 'Simpan Perubahan' : 'Simpan Data Pegawai' }}</button>
          @if ($ubah)
            <a href="{{ url('pegawai/struktur') }}" class="{{ KELAS_TOMBOL_GARIS }}">Batal</a>
          @endif
        </div>
      </form>

      @if ($ubah)
        <div class="mt-3 flex justify-end border-t border-slate-100 pt-3 text-sm">
          <form method="post" action="{{ url('pegawai/struktur') }}" data-konfirmasi="Nonaktifkan {{ $ubah['nama'] }} dari struktur? Data dan foto tetap tersimpan.">
            @csrf
            <input type="hidden" name="id" value="{{ $id }}">
            <input type="hidden" name="aksi" value="hapus">
            <button class="font-semibold text-red-600 hover:underline">Nonaktifkan pegawai</button>
          </form>
        </div>
      @endif
    </section>

    @if ($ubah)
      <section id="jabatan-tambahan" class="{{ KELAS_KARTU }} scroll-mt-24">
        <h2 class="font-bold text-biru-950">Jabatan Rangkap / Tambahan</h2>
        <p class="mt-1 text-xs text-slate-500">Edit setiap jabatan di sini. Foto dan identitas pegawai tetap satu, meskipun memiliki beberapa jabatan.</p>
        @if (!empty($ubah['penugasan']))
          <div class="mt-4 space-y-3">
            @foreach ($ubah['penugasan'] as $pj)
              @if ($pj['is_utama'])
                <div class="rounded-xl border border-biru-100 bg-biru-50 p-3 text-sm">
                  <b>{{ $pj['jabatan'] }}</b> <span class="text-xs text-biru-700">(Jabatan utama — edit melalui form pegawai di atas)</span>
                </div>
              @else
                <div class="rounded-xl border border-slate-200 p-3 {{ empty($pj['aktif']) ? 'bg-slate-50 opacity-80' : '' }}">
                  <form method="post" action="{{ url('pegawai/struktur') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="id" value="{{ $id }}">
                    <input type="hidden" name="jabatan_id" value="{{ $pj['id'] }}">
                    <input type="hidden" name="aksi" value="ubah_jabatan">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-xs font-bold text-slate-600">Jabatan tambahan #{{ $loop->iteration }} {{ empty($pj['aktif']) ? '(Nonaktif)' : '' }}</span>
                      <span class="text-xs text-slate-400">ID {{ $pj['id'] }}</span>
                    </div>
                    <label class="{{ KELAS_LABEL }}">Nama jabatan</label>
                    <input class="{{ KELAS_INPUT }}" name="jabatan_rangkap" value="{{ $pj['jabatan'] }}" maxlength="100" required>
                    <div class="grid grid-cols-2 gap-2">
                      <div>
                        <label class="{{ KELAS_LABEL }}">Unit kerja</label>
                        <select name="unit_rangkap" class="{{ KELAS_INPUT }}">
                          @foreach (UNIT_KERJA_PEJABAT as $uk => $ul)
                            <option value="{{ $uk }}" {{ $pj['unit_kerja'] === $uk ? 'selected' : '' }}>{{ $ul }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div>
                        <label class="{{ KELAS_LABEL }}">Tingkat</label>
                        <select name="tingkat_rangkap" class="{{ KELAS_INPUT }}">
                          @foreach (TINGKAT_PEJABAT as $k => $l)
                            <option value="{{ $k }}" {{ (int) $pj['tingkat'] === (int) $k ? 'selected' : '' }}>{{ $l }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                    <div class="flex items-center gap-3">
                      <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_plt_rangkap" value="1" {{ $pj['is_plt'] ? 'checked' : '' }}> Plt.</label>
                      <label class="flex items-center gap-2 text-xs">Urutan <input type="number" name="urutan_rangkap" value="{{ $pj['urutan'] }}" class="{{ KELAS_INPUT }} !w-20 !py-1"></label>
                    </div>
                    <button type="submit" class="{{ KELAS_TOMBOL }} w-full !py-2 text-xs" {{ empty($pj['aktif']) ? 'disabled' : '' }}>Simpan Perubahan Jabatan</button>
                  </form>
                  <form method="post" action="{{ url('pegawai/struktur') }}" class="mt-2" @if(!empty($pj['aktif'])) data-konfirmasi="Nonaktifkan jabatan tambahan ini? Riwayat tidak dihapus." @endif>
                    @csrf
                    <input type="hidden" name="id" value="{{ $id }}">
                    <input type="hidden" name="jabatan_id" value="{{ $pj['id'] }}">
                    <input type="hidden" name="aksi" value="{{ empty($pj['aktif']) ? 'aktifkan_jabatan' : 'hapus_jabatan' }}">
                    <button class="text-xs font-semibold {{ empty($pj['aktif']) ? 'text-emerald-700' : 'text-red-600' }} hover:underline">{{ empty($pj['aktif']) ? 'Aktifkan kembali' : 'Nonaktifkan jabatan' }}</button>
                  </form>
                </div>
              @endif
            @endforeach
          </div>
        @endif

        <form method="post" action="{{ url('pegawai/struktur') }}" class="mt-4 space-y-3 border-t border-slate-100 pt-3">
          @csrf
          <input type="hidden" name="id" value="{{ $id }}">
          <input type="hidden" name="aksi" value="tambah_jabatan">
          <div>
            <label class="{{ KELAS_LABEL }}">Tambah jabatan rangkap</label>
            <input name="jabatan_rangkap" required maxlength="100" placeholder="Contoh: Plt. Kasie Pemerintahan" class="{{ KELAS_INPUT }}">
          </div>
          <div class="grid grid-cols-2 gap-2">
            <select name="unit_rangkap" class="{{ KELAS_INPUT }}">
              @foreach (UNIT_KERJA_PEJABAT as $uk => $ul)
                <option value="{{ $uk }}">{{ $ul }}</option>
              @endforeach
            </select>
            <select name="tingkat_rangkap" class="{{ KELAS_INPUT }}">
              @foreach (TINGKAT_PEJABAT as $k => $l)
                <option value="{{ $k }}" {{ $k === 3 ? 'selected' : '' }}>{{ $l }}</option>
              @endforeach
            </select>
          </div>
          <div class="flex items-center justify-between gap-2">
            <label class="flex items-center gap-2 text-xs text-slate-700">
              <input type="checkbox" name="is_plt_rangkap" value="1" class="h-4 w-4 accent-biru-600">
              <span>Status Plt.</span>
            </label>
            <label class="flex items-center gap-1 text-xs">Urutan <input type="number" name="urutan_rangkap" value="1" class="{{ KELAS_INPUT }} !w-20 !py-1"></label>
          </div>
          <button class="{{ KELAS_TOMBOL_GARIS }} w-full text-xs">+ Tambah Jabatan Rangkap</button>
        </form>
      </section>

    @endif
  </div>
</div>
@endsection
