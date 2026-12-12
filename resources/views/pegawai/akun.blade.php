@extends('layouts.dash')
@section('isi')
@if ($sandiBaru)
  <div class="mb-5 rounded-2xl border border-biru-200 bg-biru-50 p-5 text-sm text-biru-900">
    <p class="font-bold">Berikan data masuk ini kepada pemilik akun (hanya tampil sekali):</p>
    <p class="mt-2">Email: <b>{{ $sandiBaru['email'] }}</b> · Kata sandi sementara: <b class="font-mono text-base">{{ $sandiBaru['sandi'] }}</b></p>
    <p class="mt-1 text-xs">Minta pemilik akun langsung mengganti kata sandi lewat menu "Ubah Kata Sandi" setelah masuk.</p>
  </div>
@endif

<div class="flex flex-wrap gap-2">
  @foreach (['pegawai' => 'Pegawai & admin', 'rtrw' => 'Ketua RT & RW', 'warga' => 'Warga'] as $k => $l)
    <a href="{{ url('pegawai/akun?tab=' . $k) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === $k ? 'bg-biru-600 text-white shadow-lembut' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-biru-700' }}">{{ $l }}</a>
  @endforeach
</div>

<div class="mt-5 grid gap-6 {{ in_array($tab, ['pegawai', 'rtrw'], true) ? 'lg:grid-cols-[1fr_360px]' : '' }}">
  <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <form class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-4" action="{{ url('pegawai/akun') }}">
      <input type="hidden" name="tab" value="{{ $tab }}">
      <input name="cari" maxlength="100" value="{{ $cari }}" placeholder="Cari nama, email, NIK, atau HP…" class="{{ KELAS_INPUT }} sm:max-w-xs">
      @if ($tab === 'rtrw')
        <select name="role" class="{{ KELAS_INPUT }} sm:w-36">
          <option value="">Semua peran</option>
          <option value="rt" {{ $filterRole === 'rt' ? 'selected' : '' }}>Ketua RT</option>
          <option value="rw" {{ $filterRole === 'rw' ? 'selected' : '' }}>Ketua RW</option>
        </select>
        <input name="rw" maxlength="3" inputmode="numeric" value="{{ $filterRw }}" placeholder="RW (mis. 003)" class="{{ KELAS_INPUT }} sm:w-32">
        <input name="rt" maxlength="3" inputmode="numeric" value="{{ $filterRt }}" placeholder="RT (mis. 001)" class="{{ KELAS_INPUT }} sm:w-32">
      @elseif ($tab === 'warga')
        <input name="rw" maxlength="3" inputmode="numeric" value="{{ $filterRw }}" placeholder="RW" class="{{ KELAS_INPUT }} sm:w-24">
        <input name="rt" maxlength="3" inputmode="numeric" value="{{ $filterRt }}" placeholder="RT" class="{{ KELAS_INPUT }} sm:w-24">
      @endif
      <button class="{{ KELAS_TOMBOL }}">Cari</button>
    </form>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-5 py-3">Nama</th>
            <th class="px-3">{{ $tab === 'warga' ? 'NIK & Wilayah' : ($tab === 'rtrw' ? 'Peran & Wilayah' : 'Peran') }}</th>
            <th class="px-3">{{ $tab === 'warga' ? 'Pengajuan' : 'Terakhir masuk' }}</th>
            <th class="px-3">Status</th>
            <th class="px-5"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($daftar as $a)
            <tr>
              <td class="px-5 py-3">
                <span class="block font-semibold text-slate-800">{{ $a['nama'] }}</span>
                <span class="text-xs text-slate-400">{{ $a['email'] ?: 'Belum memiliki email' }}{{ !empty($a['no_hp']) ? ' · ' . $a['no_hp'] : '' }}</span>
              </td>
              <td class="px-3 text-slate-600">
                @if ($tab === 'warga')
                  <span class="block font-mono text-xs">{{ $a['nik'] ?? '-' }}</span>
                  <span class="text-xs text-slate-400">RT {{ $a['rt'] ?? '-' }} / RW {{ $a['rw'] ?? '-' }}</span>
                @elseif ($tab === 'rtrw')
                  <span class="block font-medium text-slate-700">{{ label_role($a['role']) }}</span>
                  <span class="text-xs text-slate-500">{{ $a['role'] === 'rt' ? 'RT ' . ($a['rt'] ?? '-') . ' / ' : '' }}RW {{ $a['rw'] ?? '-' }}</span>
                @else
                  {{ label_role($a['role']) }}
                @endif
              </td>
              <td class="px-3 text-slate-600">{{ $tab === 'warga' ? (int) $a['jml'] : ($a['last_login_at'] ? tanggal_indo($a['last_login_at'], true) : '-') }}</td>
              <td class="px-3">
                @if ($a['is_active'])
                  <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>
                @else
                  <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-600">Nonaktif</span>
                @endif
                @if ($tab === 'warga' && empty($a['email']))
                  <span class="mt-1 block text-[11px] font-medium text-amber-700">Data RT/RW (tanpa akun)</span>
                @endif
              </td>
              <td class="whitespace-nowrap px-5 text-right">
                @if ((int) $a['id'] !== (int) $u['id'])
                  @if ($tab === 'rtrw')
                    <a href="{{ url('pegawai/akun?tab=rtrw&edit=' . $a['id']) }}" class="text-xs font-semibold text-indigo-700 hover:underline">Ubah</a>
                  @endif
                  @if ($tab === 'warga' && empty($a['email']))
                    <form method="post" action="{{ url('pegawai/akun') }}" class="inline-flex items-center gap-1" data-konfirmasi="Aktifkan akun warga mandiri untuk {{ $a['nama'] }}?">
                      @csrf
                      <input type="hidden" name="tab" value="warga">
                      <input type="hidden" name="id" value="{{ $a['id'] }}">
                      <input type="hidden" name="aksi" value="aktivasi_warga">
                      <input type="email" name="email" required placeholder="Email warga" class="w-40 rounded-lg border border-slate-200 px-2 py-1 text-xs">
                      <button class="text-xs font-semibold text-biru-700 hover:underline">Aktifkan akun</button>
                    </form>
                  @else
                    <form method="post" action="{{ url('pegawai/akun') }}" class="ml-3 inline" data-konfirmasi="Atur ulang kata sandi akun ini?">@csrf<input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="id" value="{{ $a['id'] }}"><input type="hidden" name="aksi" value="reset"><button class="text-xs font-semibold text-biru-700 hover:underline">Reset sandi</button></form>
                  @endif
                  <form method="post" action="{{ url('pegawai/akun') }}" class="ml-3 inline" data-konfirmasi="{{ $a['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?">@csrf<input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="id" value="{{ $a['id'] }}"><input type="hidden" name="aksi" value="aktif"><button class="text-xs font-semibold {{ $a['is_active'] ? 'text-red-600' : 'text-emerald-700' }} hover:underline">{{ $a['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                @else
                  <span class="text-xs text-slate-400">Akun kamu</span>
                @endif
              </td>
            </tr>
          @endforeach
          @if (!$daftar)<tr><td colspan="5" class="p-8 text-center text-slate-500">Tidak ada akun.</td></tr>@endif
        </tbody>
      </table>
    </div>
  </section>

  @if ($tab === 'pegawai')
    <section class="{{ KELAS_KARTU }} self-start">
      <h2 class="font-bold text-biru-950">Tambah akun pegawai</h2>
      <form method="post" action="{{ url('pegawai/akun') }}" class="mt-4 space-y-4" data-form novalidate>
        @csrf<input type="hidden" name="aksi" value="tambah"><input type="hidden" name="tab" value="pegawai">
        <div><label class="{{ KELAS_LABEL }}">Nama</label><input name="nama" required maxlength="100" class="{{ KELAS_INPUT }}"></div>
        <div><label class="{{ KELAS_LABEL }}">Email</label><input type="email" name="email" required maxlength="150" class="{{ KELAS_INPUT }}"></div>
        <div><label class="{{ KELAS_LABEL }}">Peran</label>
          <select name="role" class="{{ KELAS_INPUT }}"><option value="pegawai">Pegawai (periksa surat & berita)</option><option value="admin">Admin (semua menu)</option></select></div>
        <button data-submit class="{{ KELAS_TOMBOL }} w-full">Buat akun</button>
        <p class="text-xs text-slate-500">Kata sandi sementara dibuat otomatis dan ditampilkan sekali setelah akun dibuat.</p>
      </form>
    </section>
  @elseif ($tab === 'rtrw')
    <section class="{{ KELAS_KARTU }} self-start">
      <div class="flex items-center justify-between">
        <h2 class="font-bold text-biru-950">{{ $editAkun ? 'Ubah akun RT / RW' : 'Tambah akun RT / RW' }}</h2>
        @if ($editAkun)<a href="{{ url('pegawai/akun?tab=rtrw') }}" class="text-xs font-semibold text-slate-500 hover:underline">Batal</a>@endif
      </div>
      @php $valRole = old('role', $editAkun['role'] ?? 'rt'); @endphp
      <form method="post" action="{{ url('pegawai/akun') }}" class="mt-4 space-y-3" data-form novalidate>
        @csrf
        <input type="hidden" name="aksi" value="{{ $editAkun ? 'ubah_rtrw' : 'tambah' }}">
        <input type="hidden" name="tab" value="rtrw">
        @if ($editAkun)<input type="hidden" name="id" value="{{ $editAkun['id'] }}">@endif

        <div>
          <label class="{{ KELAS_LABEL }}">Role <span class="text-red-500">*</span></label>
          <select name="role" data-role-rtrw class="{{ KELAS_INPUT }}">
            <option value="rt" {{ $valRole === 'rt' ? 'selected' : '' }}>Ketua RT</option>
            <option value="rw" {{ $valRole === 'rw' ? 'selected' : '' }}>Ketua RW</option>
          </select>
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">Nama lengkap <span class="text-red-500">*</span></label>
          <input name="nama" required maxlength="100" value="{{ old('nama', $editAkun['nama'] ?? '') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">NIK <span class="text-xs font-normal text-slate-400">(16 digit, opsional)</span></label>
          <input name="nik" inputmode="numeric" maxlength="16" data-nik value="{{ old('nik', $editAkun['nik'] ?? '') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">Email <span class="text-red-500">*</span></label>
          <input type="email" name="email" required maxlength="150" value="{{ old('email', $editAkun['email'] ?? '') }}" class="{{ KELAS_INPUT }}">
        </div>
        <div>
          <label class="{{ KELAS_LABEL }}">Nomor telepon</label>
          <input name="no_hp" inputmode="tel" maxlength="20" value="{{ old('no_hp', $editAkun['no_hp'] ?? '') }}" placeholder="08xxxxxxxxxx" class="{{ KELAS_INPUT }}">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div data-wadah-rt class="{{ $valRole === 'rw' ? 'hidden' : '' }}">
            <label class="{{ KELAS_LABEL }}">Wilayah RT <span class="text-red-500">*</span></label>
            <input name="rt" inputmode="numeric" maxlength="3" value="{{ old('rt', $editAkun['rt'] ?? '') }}" placeholder="001" class="{{ KELAS_INPUT }}" {{ $valRole === 'rt' ? 'required' : '' }}>
          </div>
          <div>
            <label class="{{ KELAS_LABEL }}">Wilayah RW <span class="text-red-500">*</span></label>
            <input name="rw" required inputmode="numeric" maxlength="3" value="{{ old('rw', $editAkun['rw'] ?? '') }}" placeholder="003" class="{{ KELAS_INPUT }}">
          </div>
        </div>
        @if (!$editAkun)
          <div>
            <label class="{{ KELAS_LABEL }}">Kata sandi <span class="text-xs font-normal text-slate-400">(kosongkan = otomatis)</span></label>
            <input type="password" name="password" maxlength="72" class="{{ KELAS_INPUT }}">
          </div>
        @endif
        <button data-submit class="{{ KELAS_TOMBOL }} w-full">{{ $editAkun ? 'Simpan perubahan' : 'Buat akun RT/RW' }}</button>
        <p class="text-xs text-slate-500">Nomor RT/RW otomatis dinormalisasi (misal 1 menjadi 001). Wilayah penugasan hanya dapat diubah oleh admin.</p>
      </form>
    </section>
  @endif
</div>
@endsection
