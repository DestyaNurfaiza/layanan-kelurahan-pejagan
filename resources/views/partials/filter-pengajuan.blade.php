@php
  use App\Services\LaporanPengajuanService;
  $actionUrl = $actionUrl ?? url('pegawai/pengajuan');
  $resetUrl = $resetUrl ?? $actionUrl;
  $showStatus = $showStatus ?? false;
  $showSumber = $showSumber ?? false;
  $showWilayah = $showWilayah ?? false;
  $roleUser = $u['role'] ?? 'warga';
  $isKustom = ($filter['periode'] ?? 'semua') === 'kustom';
@endphp
<form method="get" action="{{ $actionUrl }}" class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
  @if (!empty($hiddenStatus))
    <input type="hidden" name="status" value="{{ $hiddenStatus }}">
  @endif

  <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <label class="mb-1 block text-xs font-semibold text-slate-500">Cari nama / NIK / kode</label>
      <input name="cari" value="{{ $filter['cari'] ?? '' }}" maxlength="100" placeholder="Nama, NIK, kode, keperluan…" class="{{ KELAS_INPUT }}">
    </div>

    <div>
      <label class="mb-1 block text-xs font-semibold text-slate-500">Dasar tanggal</label>
      <select name="dasar_tanggal" class="{{ KELAS_INPUT }}">
        @foreach (LaporanPengajuanService::DASAR_TANGGAL as $k => $lbl)
          <option value="{{ $k }}" {{ ($filter['dasar_tanggal'] ?? 'diajukan_at') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="mb-1 block text-xs font-semibold text-slate-500">Periode</label>
      <select name="periode" data-periode-filter class="{{ KELAS_INPUT }}">
        @foreach (LaporanPengajuanService::PERIODE as $k => $lbl)
          <option value="{{ $k }}" {{ ($filter['periode'] ?? 'semua') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="mb-1 block text-xs font-semibold text-slate-500">Jenis surat</label>
      <select name="layanan" class="{{ KELAS_INPUT }}">
        <option value="">Semua layanan</option>
        @foreach (layanan_per_seksi($semuaLayanan) as $kunciSeksi => $isiSeksi)
          <optgroup label="{{ nama_seksi($kunciSeksi) }}">
            @foreach ($isiSeksi as $l)
              <option value="{{ $l['id'] }}" {{ (int) ($filter['layanan'] ?? 0) === (int) $l['id'] ? 'selected' : '' }}>{{ $l['nama'] }}</option>
            @endforeach
          </optgroup>
        @endforeach
      </select>
    </div>

    <div data-rentang-kustom class="{{ $isKustom ? '' : 'hidden' }} sm:col-span-2 grid grid-cols-2 gap-3">
      <div>
        <label class="mb-1 block text-xs font-semibold text-slate-500">Dari tanggal</label>
        <input type="date" name="dari_tanggal" value="{{ $filter['dari_tanggal'] ?? '' }}" class="{{ KELAS_INPUT }}">
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold text-slate-500">Sampai tanggal</label>
        <input type="date" name="sampai_tanggal" value="{{ $filter['sampai_tanggal'] ?? '' }}" class="{{ KELAS_INPUT }}">
      </div>
    </div>

    @if ($showStatus)
      <div>
        <label class="mb-1 block text-xs font-semibold text-slate-500">Status</label>
        <select name="status" class="{{ KELAS_INPUT }}">
          <option value="semua" {{ ($filter['status'] ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua status</option>
          @foreach (STATUS_PENGAJUAN as $k => [$lbl, $_])
            <option value="{{ $k }}" {{ ($filter['status'] ?? '') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
          @endforeach
        </select>
      </div>
    @endif

    @if ($showSumber)
      <div>
        <label class="mb-1 block text-xs font-semibold text-slate-500">Sumber pengajuan</label>
        <select name="sumber" class="{{ KELAS_INPUT }}">
          <option value="">Semua sumber</option>
          <option value="mandiri" {{ ($filter['sumber'] ?? '') === 'mandiri' ? 'selected' : '' }}>Mandiri</option>
          <option value="rt" {{ ($filter['sumber'] ?? '') === 'rt' ? 'selected' : '' }}>Melalui Ketua RT</option>
          <option value="rw" {{ ($filter['sumber'] ?? '') === 'rw' ? 'selected' : '' }}>Melalui Ketua RW</option>
        </select>
      </div>
    @endif

    @if ($showWilayah && (in_array($roleUser, ['pegawai', 'admin', 'rw'], true)))
      <div class="grid grid-cols-2 gap-2">
        <div>
          <label class="mb-1 block text-xs font-semibold text-slate-500">RT</label>
          <input name="rt" value="{{ $filter['rt'] ?? '' }}" maxlength="3" inputmode="numeric" placeholder="001" class="{{ KELAS_INPUT }}">
        </div>
        @if (in_array($roleUser, ['pegawai', 'admin'], true))
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-500">RW</label>
            <input name="rw" value="{{ $filter['rw'] ?? '' }}" maxlength="3" inputmode="numeric" placeholder="003" class="{{ KELAS_INPUT }}">
          </div>
        @endif
      </div>
    @endif
  </div>

  <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
    <div class="flex flex-wrap items-center gap-2">
      <button type="submit" class="{{ KELAS_TOMBOL }} !py-2 text-xs">Terapkan Filter</button>
      <a href="{{ $resetUrl }}" class="{{ KELAS_TOMBOL_GARIS }} !py-1.5 text-xs">Reset Filter</a>
      <span class="ml-1 text-xs text-slate-500">Ditemukan <b>{{ $total }}</b> pengajuan</span>
    </div>

    @if (!empty($exportUrl) || !empty($exportWordUrl))
      <div class="flex flex-wrap items-center gap-2">
        @if (!empty($exportUrl))
          @if ($total > 0)
            <a href="{{ $exportUrl }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
              <span>⬇ Export Excel (.xlsx)</span>
            </a>
          @else
            <button type="button" disabled title="Tidak ada data untuk diekspor" class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-500">
              <span>Export Excel (.xlsx)</span>
            </button>
          @endif
        @endif

        @if (!empty($exportWordUrl))
          @if ($total > 0)
            <a href="{{ $exportWordUrl }}" class="inline-flex items-center gap-2 rounded-xl bg-biru-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-biru-700">
              <span>⬇ Export Word (.docx)</span>
            </a>
          @else
            <button type="button" disabled title="Tidak ada data untuk diekspor" class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-500">
              <span>Export Word (.docx)</span>
            </button>
          @endif
        @endif
      </div>
    @endif
  </div>
</form>
