{{-- HALAMAN BERITA PUBLIK (pengganti berita.php): daftar semua berita, atau baca satu berita (?id=) --}}
@include('partials.head')
<body class="bg-white font-sans text-slate-800 antialiased">
<div id="progres"></div>
@include('partials.nav_publik')

<main class="min-h-screen bg-gradient-to-b from-biru-50 via-white to-white pb-20 pt-28">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">

  @if ($idBerita && !$satu)
    <div class="mx-auto max-w-xl py-20 text-center">
      <h1 class="text-2xl font-extrabold text-biru-950">Berita tidak ditemukan</h1>
      <a href="{{ url('berita') }}" class="mt-4 inline-block font-semibold text-biru-700 hover:underline">&larr; Semua berita</a>
    </div>

  @elseif ($satu)
    @php $w = WARNA_KATEGORI[$satu['kategori']] ?? WARNA_KATEGORI['Berita']; @endphp
    <div class="grid gap-10 lg:grid-cols-[1fr_300px]">
      <article>
        <a href="{{ url('berita') }}" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Semua berita</a>
        <div class="mt-4 flex items-center gap-3 text-sm">
          <span class="rounded-full {{ $w['chip'] }} px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white">{{ $satu['kategori'] }}</span>
          <time class="text-slate-500">{{ tanggal_indo($satu['tanggal']) }}</time>
        </div>
        <h1 class="mt-3 text-3xl font-extrabold leading-tight text-biru-950 sm:text-4xl">{{ $satu['judul'] }}</h1>
        @if ($satu['gambar'])
          <img src="{{ asset($satu['gambar']) }}" alt="" class="mt-6 aspect-[16/9] w-full rounded-2xl object-cover">
        @endif
        <div class="mt-6 max-w-3xl space-y-5 text-lg leading-relaxed text-slate-700">
          @foreach (preg_split('/\n\s*\n/', $satu['isi']) as $par)<p>{!! nl2br(e(trim($par))) !!}</p>@endforeach
        </div>
      </article>
      <aside class="lg:pt-10">
        <h2 class="text-sm font-bold uppercase tracking-[.2em] text-biru-600">Berita lainnya</h2>
        <ul class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
          @foreach ($lain as $l)
            <li><a href="{{ url('berita?id=' . $l['id']) }}" class="block p-4 hover:bg-biru-50/50"><span class="text-xs text-slate-400">{{ tanggal_indo($l['tanggal']) }} · {{ $l['kategori'] }}</span><span class="mt-1 block font-semibold leading-snug text-biru-950">{{ $l['judul'] }}</span></a></li>
          @endforeach
          @if (!$lain)<li class="p-4 text-sm text-slate-500">Belum ada berita lain.</li>@endif
        </ul>
      </aside>
    </div>

  @else
    <p class="text-xs font-bold uppercase tracking-[.2em] text-biru-600">Berita &amp; Kegiatan</p>
    <h1 class="mt-3 text-4xl font-extrabold text-biru-950 sm:text-5xl">Kabar dari {{ kel('nama') }}</h1>

    <div class="mt-8 flex flex-wrap gap-2">
      @foreach (['' => 'Semua'] + array_combine(array_keys(WARNA_KATEGORI), array_keys(WARNA_KATEGORI)) as $k => $l)
        <a href="{{ url('berita' . ($k ? '?kategori=' . urlencode($k) : '')) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $kategori === $k ? 'bg-biru-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-biru-700' }}">{{ $l }}</a>
      @endforeach
    </div>

    @if (!$daftar)
      <p class="mt-10 rounded-2xl border-2 border-dashed border-slate-200 p-10 text-center text-slate-500">Belum ada berita.</p>
    @endif
    <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      @foreach ($daftar as $b)
        @php $w = WARNA_KATEGORI[$b['kategori']] ?? WARNA_KATEGORI['Berita']; @endphp
        <a href="{{ url('berita?id=' . $b['id']) }}" class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-300 hover:-translate-y-1 hover:shadow-xl">
          <div class="relative aspect-[16/10] overflow-hidden">
            @if ($b['gambar'])
              <img src="{{ asset($b['gambar']) }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @else
              <div class="grid h-full w-full place-items-center bg-gradient-to-br {{ $w['latar'] }}"><svg class="h-14 w-14 text-white/80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $w['ikon'] }}"/></svg></div>
            @endif
            <span class="absolute left-4 top-4 rounded-full {{ $w['chip'] }} px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white">{{ $b['kategori'] }}</span>
          </div>
          <div class="flex flex-1 flex-col p-6">
            <time class="text-xs font-semibold text-slate-400">{{ tanggal_indo($b['tanggal']) }}</time>
            <h2 class="mt-2 text-lg font-bold leading-snug text-biru-950 group-hover:text-biru-700">{{ $b['judul'] }}</h2>
            <p class="mt-2 line-clamp-3 text-sm text-slate-500">{{ $b['ringkas'] }}</p>
            <span class="mt-auto pt-5 text-sm font-bold text-biru-700">Baca &rarr;</span>
          </div>
        </a>
      @endforeach
    </div>

    @if ($jmlHal > 1)
      <div class="mt-10 flex justify-center gap-2">
        @for ($h = 1; $h <= $jmlHal; $h++)
          <a href="{{ url('berita?' . http_build_query(array_filter(['kategori' => $kategori, 'hal' => $h]))) }}" class="grid h-10 w-10 place-items-center rounded-full text-sm font-semibold {{ $h === $hal ? 'bg-biru-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">{{ $h }}</a>
        @endfor
      </div>
    @endif
  @endif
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
