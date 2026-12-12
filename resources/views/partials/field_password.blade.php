{{-- Kolom kata sandi dengan tombol tampil/sembunyi. Variabel: $namaField, $labelField, $autocomplete, $meter --}}
@php $idField = $namaField; @endphp
<div>
  <label for="{{ $idField }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $labelField }}</label>
  <div class="relative">
    <input id="{{ $idField }}" name="{{ $namaField }}" type="password" required autocomplete="{{ $autocomplete }}"
           {{ $meter ? 'data-strength' : '' }} {!! $namaField === 'password_confirm' ? 'data-confirm="password"' : '' !!}
           class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-12 text-sm outline-none transition focus:border-biru-500 focus:ring-4 focus:ring-biru-100">
    <button type="button" data-toggle-password="{{ $idField }}" class="absolute inset-y-0 right-0 px-4 text-slate-400 hover:text-biru-700" aria-label="Tampilkan kata sandi">
      <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
    </button>
  </div>
  @if ($meter)
    <div class="mt-2 grid grid-cols-4 gap-1" data-strength-bar>
      <span class="h-1.5 rounded-full bg-slate-200"></span><span class="h-1.5 rounded-full bg-slate-200"></span>
      <span class="h-1.5 rounded-full bg-slate-200"></span><span class="h-1.5 rounded-full bg-slate-200"></span>
    </div>
    <p class="mt-1 text-xs text-slate-500" data-strength-text>Minimal 8 karakter, berisi huruf dan angka.</p>
  @else
    <p class="mt-1 hidden text-xs" data-confirm-text></p>
  @endif
</div>
