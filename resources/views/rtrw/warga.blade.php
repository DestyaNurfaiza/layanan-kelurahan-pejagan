@extends('layouts.dash')
@section('isi')
<div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
  <div>
    <h1 class="text-2xl font-extrabold text-biru-950">Data Warga</h1>
    <p class="mt-1 text-sm text-slate-500">
      Cakupan wilayah: {{ $u['role'] === 'rt' ? 'RT ' . ($u['rt'] ?? '-') . ' / RW ' . ($u['rw'] ?? '-') : 'RW ' . ($u['rw'] ?? '-') }}
    </p>
  </div>
  <a href="{{ url('rtrw/warga/form') }}" class="{{ KELAS_TOMBOL }} shrink-0">+ Tambah Warga</a>
</div>

<form class="mt-5 flex flex-col gap-3 sm:flex-row" action="{{ url('rtrw/warga') }}">
  <input name="cari" value="{{ $cari }}" maxlength="100" placeholder="Cari nama atau NIK warga…" class="{{ KELAS_INPUT }} sm:max-w-sm">
  @if ($u['role'] === 'rw')
    <select name="rt" class="{{ KELAS_INPUT }} sm:w-44">
      <option value="">Semua RT di RW {{ $u['rw'] ?? '-' }}</option>
      @foreach ($daftarRt as $rtOpt)
        <option value="{{ $rtOpt }}" {{ $filterRt === $rtOpt ? 'selected' : '' }}>RT {{ $rtOpt }}</option>
      @endforeach
    </select>
  @endif
  <button class="{{ KELAS_TOMBOL }}">Cari</button>
</form>

<section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
  @if (!$daftar)
    <div class="p-10 text-center text-sm text-slate-500">
      Belum ada data warga pada wilayah ini.<br>
      <a href="{{ url('rtrw/warga/form') }}" class="mt-2 inline-block font-semibold text-biru-700 hover:underline">+ Tambah data warga baru</a>
    </div>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
          <tr>
            <th class="px-5 py-3">Nama &amp; NIK</th>
            <th class="px-3">Wilayah</th>
            <th class="px-3">Alamat</th>
            <th class="px-3">Kontak / Akun</th>
            <th class="px-3">Pengajuan</th>
            <th class="px-5"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach ($daftar as $w)
            <tr class="hover:bg-biru-50/40">
              <td class="px-5 py-3">
                <a href="{{ url('rtrw/warga/detail?id=' . $w['id']) }}" class="block font-semibold text-slate-800 hover:text-biru-700">{{ $w['nama'] }}</a>
                <span class="font-mono text-xs text-slate-400">NIK: {{ $w['nik'] ?? '-' }}</span>
              </td>
              <td class="whitespace-nowrap px-3 text-slate-600">RT {{ $w['rt'] ?? '-' }} / RW {{ $w['rw'] ?? '-' }}</td>
              <td class="max-w-xs truncate px-3 text-slate-600">{{ $w['alamat'] ?? '-' }}</td>
              <td class="px-3 text-xs text-slate-500">
                <span class="block">{{ $w['no_hp'] ?? '-' }}</span>
                <span class="{{ empty($w['email']) ? 'text-amber-700' : 'text-emerald-700' }}">
                  {{ empty($w['email']) ? 'Tanpa akun mandiri' : $w['email'] }}
                </span>
              </td>
              <td class="px-3 text-slate-600">{{ (int) $w['jml_pengajuan'] }}</td>
              <td class="whitespace-nowrap px-5 text-right space-x-2">
                <a href="{{ url('rtrw/ajukan?warga=' . $w['id']) }}" class="rounded-lg bg-biru-50 px-3 py-1.5 text-xs font-semibold text-biru-700 hover:bg-biru-100">Ajukan Surat</a>
                <a href="{{ url('rtrw/warga/form?id=' . $w['id']) }}" class="text-xs font-semibold text-slate-600 hover:text-biru-700 hover:underline">Ubah</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
