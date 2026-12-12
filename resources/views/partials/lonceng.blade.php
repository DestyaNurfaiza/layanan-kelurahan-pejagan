{{-- Lonceng notifikasi (menu atas warga & pegawai). Diperbarui otomatis oleh assets/js/app.js tiap 20 detik. --}}
@php $notifBaru = jumlah_notifikasi_baru((int) $u['id']); @endphp
<div class="relative" data-lonceng
     data-url="{{ url('notifikasi?json=1') }}"
     data-aksi="{{ url('notifikasi') }}"
     data-csrf="{{ csrf_token() }}"
     data-terakhir="{{ id_notifikasi_terakhir((int) $u['id']) }}">
  <button type="button" data-lonceng-tombol aria-label="Notifikasi" class="relative grid h-10 w-10 place-items-center rounded-full text-slate-600 transition hover:bg-slate-100 hover:text-biru-700">
    <svg class="h-6 w-6" data-lonceng-ikon fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1"/></svg>
    <span data-lonceng-jumlah class="absolute -right-0.5 -top-0.5 min-w-[18px] rounded-full bg-red-500 px-1 text-center text-[10px] font-bold leading-[18px] text-white ring-2 ring-white {{ $notifBaru ? '' : 'hidden' }}">{{ $notifBaru > 9 ? '9+' : $notifBaru }}</span>
  </button>

  <div data-lonceng-panel class="absolute right-0 top-12 z-50 hidden w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-2xl">
    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
      <p class="font-bold text-biru-950">Notifikasi</p>
      <button type="button" data-lonceng-baca-semua class="text-xs font-semibold text-biru-700 hover:underline">Tandai semua dibaca</button>
    </div>
    <button type="button" data-lonceng-izin class="hidden w-full bg-biru-50 px-4 py-2.5 text-left text-xs font-semibold text-biru-700 hover:bg-biru-100">🔔 Aktifkan notifikasi browser, supaya tetap muncul walau tab lain sedang dibuka</button>
    <div data-lonceng-daftar class="max-h-96 overflow-y-auto"><p class="p-6 text-center text-sm text-slate-400">Memuat…</p></div>
    <a href="{{ url('notifikasi') }}" class="block border-t border-slate-100 py-2.5 text-center text-sm font-semibold text-biru-700 hover:bg-slate-50">Lihat semua</a>
  </div>
</div>
