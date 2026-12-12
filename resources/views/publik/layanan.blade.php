{{-- SEMUA SURAT YANG BISA DIAJUKAN ONLINE (/layanan), dikelompokkan & bisa disaring per seksi --}}
@include('partials.head')
<body class="bg-white font-sans text-slate-800 antialiased">
<div id="progres"></div>
@include('partials.nav_publik')

<main class="min-h-screen bg-gradient-to-b from-biru-50 via-white to-white pb-20 pt-28">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <a href="{{ url('/') }}#layanan" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Kembali ke beranda</a>
    <div class="mt-4 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
      <div>
        <p class="text-xs font-bold uppercase tracking-[.2em] text-biru-600">Layanan Kami</p>
        <h1 class="mt-3 text-4xl font-extrabold text-biru-950 sm:text-5xl">Semua surat online</h1>
        <p class="mt-3 text-slate-600">{{ count($layanan) }} jenis surat di {{ kel('nama') }}. Semua memerlukan syarat umum:
          @foreach ($syaratUmum as $s)<span class="font-semibold text-biru-700">{{ $s }}</span>{{ $loop->last ? '.' : ', ' }}@endforeach
        </p>
      </div>
      <div class="flex flex-wrap gap-2" data-saring-seksi>
        <button type="button" data-seksi="" aria-pressed="true" class="rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-biru-200 transition aria-pressed:bg-biru-700 aria-pressed:text-white aria-pressed:ring-biru-700 bg-white text-biru-700">Semua</button>
        @foreach (daftar_seksi() as $kunciSeksi => $namaSeksi)
          <button type="button" data-seksi="{{ $kunciSeksi }}" aria-pressed="false" class="rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-biru-200 transition aria-pressed:bg-biru-700 aria-pressed:text-white aria-pressed:ring-biru-700 bg-white text-biru-700">{{ $namaSeksi }}</button>
        @endforeach
      </div>
    </div>

    <div class="mt-8 max-w-xl">
      <label for="cari-jenis-layanan" class="mb-2 block text-sm font-semibold text-biru-950">Cari jenis layanan</label>
      <input id="cari-jenis-layanan" type="search" maxlength="100" autocomplete="off" placeholder="Contoh: ijin keramaian, domisili, usaha…" class="w-full rounded-2xl border border-biru-200 bg-white px-5 py-3 text-sm outline-none focus:border-biru-600 focus:ring-2 focus:ring-biru-100" aria-controls="daftar-jenis-layanan">
      <p class="mt-2 text-xs text-slate-500" data-hasil-layanan role="status" aria-live="polite"></p>
    </div>
    <p data-kosong-layanan hidden class="mt-6 rounded-xl border border-dashed border-slate-200 p-8 text-center text-slate-600">Layanan tidak ditemukan. Coba kata kunci lain atau pilih Semua seksi.</p>
    <div id="daftar-jenis-layanan" class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" style="perspective:1200px">
      @foreach ($layanan as $i => $l)
        @include('publik.kartu-layanan')
      @endforeach
    </div>
    @if (!$layanan)<p class="mt-10 rounded-2xl border-2 border-dashed border-slate-200 p-10 text-center text-slate-500">Belum ada layanan.</p>@endif
  </div>
</main>

<footer class="bg-biru-950 text-white/60">
  <div class="gradasi-bpb h-px opacity-60"></div>
  <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-5 py-8 text-sm sm:flex-row sm:px-8">
    <p><span class="font-bold uppercase text-white">{{ kel('nama') }}</span> · &copy; {{ date('Y') }} · {{ kel('wilayah') }}</p>
    <a href="{{ url('login?peran=pegawai') }}" class="hover:text-white">Masuk pegawai</a>
  </div>
</footer>
<button id="ke-atas" type="button" aria-label="Kembali ke atas" class="fixed bottom-6 right-6 z-40 grid h-12 w-12 place-items-center rounded-full bg-biru-700 text-white shadow-lembut hover:bg-biru-800">
  <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
</button>
<script src="{{ asset('assets/js/beranda.js') }}?v={{ @filemtime(public_path('assets/js/beranda.js')) }}" nonce="{{ csp_nonce() }}"></script>
</body>
</html>
