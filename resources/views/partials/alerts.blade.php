{{-- Menampilkan pesan sukses/gagal dan tautan uji (mode pengembangan). --}}
@php
  $gaya = [
      'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
      'error'   => 'bg-red-50 border-red-200 text-red-700',
      'info'    => 'bg-biru-50 border-biru-200 text-biru-800',
  ];
  $tautanUji = session()->pull('tautan_uji');
@endphp
@foreach (ambil_flash() as $pesanFlash)
  <div class="mb-4 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $gaya[$pesanFlash['jenis']] ?? $gaya['info'] }}" role="alert" data-alert>
    <span class="flex-1">{{ $pesanFlash['pesan'] }}</span>
    <button type="button" class="opacity-60 hover:opacity-100" data-tutup-alert aria-label="Tutup">&times;</button>
  </div>
@endforeach
@if (!empty($tautanUji))
  <div class="mb-4 rounded-xl border border-dashed border-kabut-400 bg-kabut-50 px-4 py-3 text-sm text-slate-700">
    <p class="font-semibold">Mode pengembangan</p>
    <p class="mt-1">Email belum diatur, jadi tautan reset ditampilkan di sini:</p>
    <a class="mt-2 block break-all font-medium text-biru-700 underline" href="{{ $tautanUji }}">{{ $tautanUji }}</a>
  </div>
@endif
