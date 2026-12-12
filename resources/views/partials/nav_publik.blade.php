{{-- Navbar halaman publik (beranda & berita). Butuh: $menu, $u, $awalanMenu. --}}
<!-- ================= NAVBAR ================= -->
<header id="nav" class="fixed inset-x-0 top-0 z-[60] border-b border-slate-200/80 bg-white/95 backdrop-blur">
  <nav class="nav-isi mx-auto flex h-20 max-w-7xl items-center justify-between gap-6 px-5 sm:px-8">
    <!-- Nama kelurahan (tanpa logo) -->
    <a href="{{ $awalanMenu }}#beranda" class="leading-tight">
      <span class="block text-lg font-extrabold uppercase tracking-tight text-biru-800 sm:text-xl">{{ kel('nama') }}</span>
      <span class="block text-[11px] font-medium text-slate-500">Layanan Surat Online</span>
    </a>

    <div class="hidden items-center gap-7 text-sm font-semibold uppercase tracking-wide text-slate-700 xl:flex xl:gap-9">
      @foreach ($menu as $idMenu => $labelMenu)
        <a href="{{ $awalanMenu }}#{{ $idMenu }}" class="nav-link transition-colors hover:text-biru-700" data-nav="{{ $idMenu }}">{{ $labelMenu }}</a>
      @endforeach
    </div>

    <div class="hidden shrink-0 items-center gap-3 xl:flex">
      @if ($u)
        <a href="{{ url(halaman_awal($u)) }}" class="rounded-full bg-biru-700 px-7 py-2.5 text-sm font-semibold text-white shadow-lembut transition hover:bg-biru-800">Dasbor</a>
      @else
        <a href="{{ url('daftar') }}" class="rounded-full border-2 border-biru-700 px-6 py-2 text-sm font-semibold text-biru-700 transition hover:bg-biru-50">Daftar</a>
        <a href="{{ url('login') }}" class="rounded-full border-2 border-biru-700 bg-biru-700 px-7 py-2 text-sm font-semibold text-white shadow-lembut transition hover:border-biru-800 hover:bg-biru-800">Masuk</a>
      @endif
    </div>

    <button type="button" class="burger relative grid shrink-0 gap-1 rounded-lg p-2 text-biru-800 xl:hidden" data-burger aria-label="Buka menu" aria-controls="menu-layar" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </nav>
</header>

  <!-- Menu HP -->
  <div id="menu-layar" inert aria-hidden="true" class="fixed inset-0 z-[55] flex flex-col justify-center overflow-y-auto bg-white px-8 pb-6 pt-24 xl:hidden">
    @php $iMenu = 0; @endphp
    @foreach ($menu as $idMenu => $labelMenu)
      <a href="{{ $awalanMenu }}#{{ $idMenu }}" class="menu-item flex items-center justify-between border-b border-slate-200 py-5 text-2xl font-bold text-biru-900 hover:text-biru-600" style="transition-delay:{{ 0.12 + $iMenu++ * 0.06 }}s">
        {{ $labelMenu }} <span class="text-sm font-semibold text-biru-400">0{{ $iMenu }}</span>
      </a>
    @endforeach
    <div class="menu-item mt-10 grid grid-cols-2 gap-3" style="transition-delay:.4s">
      @if ($u)
        <a href="{{ url(halaman_awal($u)) }}" class="col-span-2 rounded-full bg-biru-700 py-3.5 text-center font-semibold text-white">Ke Dasbor</a>
      @else
        <a href="{{ url('daftar') }}" class="rounded-full border-2 border-biru-700 py-3 text-center font-semibold text-biru-700">Daftar</a>
        <a href="{{ url('login') }}" class="rounded-full border-2 border-biru-700 bg-biru-700 py-3 text-center font-semibold text-white">Masuk</a>
      @endif
    </div>
  </div>
