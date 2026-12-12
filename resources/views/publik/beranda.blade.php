{{-- BERANDA PUBLIK (pengganti index.php) --}}
@include('partials.head')
<body class="bg-white font-sans text-slate-800 antialiased">

<div id="preloader" aria-hidden="true"><span class="cincin"></span></div>
<div id="progres"></div>

@include('partials.nav_publik')

<main>
<!-- ================= HERO ================= -->
<section id="beranda" class="relative overflow-hidden bg-gradient-to-br from-biru-100 via-white to-biru-100 pb-28 pt-28 lg:pb-32 lg:pt-32">
  <div class="pointer-events-none absolute inset-x-0 bottom-0 h-40 bg-gradient-to-b from-transparent to-white"></div>
  <!-- cahaya lembut -->
  <div class="pointer-events-none absolute -left-32 top-24 h-80 w-80 rounded-full bg-biru-300/30 blur-3xl"></div>
  <div class="pointer-events-none absolute -right-24 bottom-0 h-96 w-96 rounded-full bg-biru-400/20 blur-3xl"></div>

  <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-5 sm:px-8 lg:grid-cols-2">
    <!-- Teks -->
    <div>
      <p class="intro text-sm font-semibold uppercase tracking-[.2em] text-slate-500" style="--d:.25s">Selamat datang di</p>

      <h1 class="mt-2 text-[clamp(2.6rem,6.2vw,5.2rem)] font-extrabold uppercase leading-[1.02] tracking-tight" aria-label="{{ kel('nama') }}">
        <span class="block text-biru-900" data-split>Kelurahan</span>
        <span class="block text-biru-600" data-split style="--mulai:.7s">{{ $namaPendek }}</span>
      </h1>

      <span class="garis-aksen mt-7 block h-1 rounded-full"></span>
      <p class="intro mt-5 text-sm font-bold uppercase tracking-[.25em] text-biru-800" style="--d:1.1s">{{ kel('slogan') }}</p>

      <p class="intro mt-4 max-w-lg text-lg text-slate-600" style="--d:1.25s">
        Urus surat keterangan <span class="font-semibold text-biru-700" data-ketik='["dari rumah","tanpa antre","lebih cepat","kapan saja"]'>dari rumah</span><span class="kursor-ketik"></span>
      </p>

      <div class="intro mt-9 flex flex-wrap gap-3" style="--d:1.4s">
        <a href="{{ $tujuanAjukan }}" data-magnet class="tombol-kilau inline-flex items-center gap-2 rounded-full bg-biru-700 px-7 py-3.5 font-semibold text-white shadow-lembut hover:bg-biru-800">
          Ajukan Surat
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </a>
        <a href="#layanan" data-magnet class="inline-flex items-center rounded-full border-2 border-biru-700 bg-white px-7 py-3 font-semibold text-biru-700 hover:bg-biru-50">Cek Syarat</a>
      </div>
    </div>

    <!-- Gambar kelurahan -->
    <div class="intro relative" style="--d:.5s">
      <div class="gambar-hero relative overflow-hidden rounded-[2rem] border-[10px] border-white bg-white shadow-[0_40px_80px_-30px_rgba(30,58,138,.45)]" data-gambar>
        <img src="{{ asset($gambarHero) }}" alt="Kantor {{ kel('nama') }}" class="aspect-[15/11] w-full object-cover">
      </div>

      <!-- kartu kecil melayang -->
      <div class="melayang absolute -bottom-6 left-3 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-slate-100 sm:-left-8 sm:bottom-10">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 13l4 4L19 7"/></svg>
        </span>
        <span class="leading-tight"><span class="block text-sm font-bold text-slate-800">Surat siap diambil</span><span class="block text-xs text-slate-500">Status dipantau online</span></span>
      </div>
      <div class="melayang b absolute -right-3 top-8 hidden items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-slate-100 sm:flex">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-biru-50 text-biru-600">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </span>
        <span class="leading-tight"><span class="block text-sm font-bold text-slate-800">Tanpa antre</span><span class="block text-xs text-slate-500">Ajukan dari HP</span></span>
      </div>
    </div>
  </div>
</section>

<!-- ================= "SAYA INGIN" ================= -->
<section class="relative z-10 -mt-14 px-5 sm:px-8">
  <form action="{{ url('warga/ajukan') }}" method="get" class="mx-auto flex max-w-5xl flex-col gap-4 rounded-3xl bg-white p-5 shadow-[0_20px_50px_-20px_rgba(30,58,138,.35)] ring-1 ring-slate-100 sm:p-6 md:flex-row md:items-center" data-reveal="naik">
    <label for="pilih-layanan" class="shrink-0 text-lg font-extrabold uppercase text-biru-700">Saya ingin:</label>
    <div class="relative flex-1">
      <select id="pilih-layanan" name="layanan" class="w-full appearance-none border-0 border-b-2 border-slate-200 bg-transparent py-3 pr-10 text-lg font-medium text-slate-800 outline-none transition focus:border-biru-600">
        @foreach (layanan_per_seksi($layanan) as $kunciSeksi => $isiSeksi)
          <optgroup label="{{ nama_seksi($kunciSeksi) }}">
            @foreach ($isiSeksi as $l)
              <option value="{{ $l['id'] }}">Mengurus {{ $l['nama'] }}</option>
            @endforeach
          </optgroup>
        @endforeach
      </select>
      <svg class="pointer-events-none absolute right-1 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </div>
    <button class="shrink-0 rounded-full bg-biru-700 px-8 py-3.5 text-sm font-bold uppercase tracking-wide text-white shadow-lembut transition hover:bg-biru-800">Ajukan Sekarang</button>
  </form>
</section>

<!-- ================= LAYANAN ================= -->
<section id="layanan" class="relative bg-gradient-to-b from-white via-biru-50/60 to-white pb-20 pt-24">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
      <div data-reveal="kiri">
        {!! label_bagian('Layanan Kami') !!}
        <h2 class="mt-4 text-4xl font-extrabold text-biru-950 sm:text-5xl">Pelayanan di<br>{{ kel('nama') }}</h2>
      </div>
      <div class="max-w-md" data-reveal="kanan">
        <p class="text-slate-600">Semua pelayanan memerlukan syarat umum berikut, ditambah syarat khusus sesuai jenis surat.</p>
        <div class="mt-4 flex flex-wrap gap-2">
          @foreach ($syaratUmum as $s)
            <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-biru-700 ring-1 ring-biru-200">{{ $s }}</span>
          @endforeach
        </div>
      </div>
    </div>

    <!-- Pelayanan per seksi -->
    <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
      @foreach (kel('seksi') as $kunciSeksi => $seksi)
        <div class="rounded-2xl border border-slate-200 bg-white p-6" data-reveal="naik" data-delay="{{ $loop->index * 80 }}">
          <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-biru-600">{{ $seksi['nama'] }}</p>
            @if (!empty($seksi['pegawai']))<span class="shrink-0 rounded-full bg-biru-50 px-2 py-0.5 text-[11px] font-semibold text-biru-700">{{ $seksi['pegawai'] }} pegawai</span>@endif
          </div>
          <ol class="mt-4 space-y-2 text-sm text-slate-700">
            @foreach ($seksi['pelayanan'] as $n => $item)
              <li class="flex gap-3"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-biru-50 text-[10px] font-bold text-biru-700">{{ $n + 1 }}</span>{{ $item }}</li>
            @endforeach
          </ol>
        </div>
      @endforeach
    </div>

    <!-- Syarat khusus ahli waris -->
    <div class="mt-5 flex flex-col gap-4 rounded-2xl border border-amber-200 bg-amber-50/70 p-6 lg:flex-row lg:items-center" data-reveal="naik">
      <p class="shrink-0 font-bold text-amber-900">Syarat khusus ahli waris</p>
      <div class="flex flex-wrap gap-2">
        @foreach (kel('syarat_ahli_waris') as $n => $s)
          <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">{{ $n + 1 }}. {{ $s }}</span>
        @endforeach
      </div>
    </div>

    <!-- Surat yang bisa diajukan online (sebagian; selengkapnya di halaman /layanan) -->
    <div class="mt-16 flex flex-col justify-between gap-5 lg:flex-row lg:items-end" data-reveal="naik">
      <div>
        <h3 class="text-2xl font-extrabold text-biru-950 sm:text-3xl">Surat yang bisa kamu ajukan online</h3>
        <p class="mt-2 text-sm text-slate-500">Beberapa surat yang paling sering diajukan. Ada {{ $jumlahLayanan }} jenis surat secara keseluruhan.</p>
      </div>
      <a href="{{ url('layanan') }}" class="group inline-flex shrink-0 items-center gap-2 font-bold text-biru-700">Lihat semua surat <span class="transition group-hover:translate-x-1">&rarr;</span></a>
    </div>

    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" style="perspective:1200px">
      @foreach ($layananUnggulan as $i => $l)
        @include('publik.kartu-layanan')
      @endforeach
    </div>

    <div class="mt-10 text-center" data-reveal="naik">
      <a href="{{ url('layanan') }}" class="inline-flex items-center gap-2 rounded-full border-2 border-biru-700 px-7 py-3 text-sm font-semibold text-biru-700 transition hover:bg-biru-700 hover:text-white">
        Lihat selengkapnya ({{ $jumlahLayanan }} surat) <span>&rarr;</span>
      </a>
    </div>
  </div>
</section>

<!-- ================= ALUR ================= -->
<section id="alur" class="py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="mx-auto flex max-w-2xl flex-col items-center text-center" data-reveal="naik">
      {!! label_bagian('Alur Pengajuan') !!}
      <h2 class="mt-4 text-4xl font-extrabold text-biru-950 sm:text-5xl">Lima langkah, surat di tangan</h2>
    </div>

    <div class="relative mt-16" data-alur>
      <div class="absolute left-[27px] top-0 h-full w-[3px] rounded bg-biru-100 md:left-[10%] md:right-[10%] md:top-[27px] md:h-[3px] md:w-auto">
        <div class="alur-isi h-full w-full rounded bg-gradient-to-b from-biru-700 via-biru-300 to-biru-700 md:bg-gradient-to-r"></div>
      </div>
      <ol class="relative grid gap-10 md:grid-cols-5 md:gap-6">
        @foreach ($alur as $i => [$t, $d])
          <li class="langkah flex gap-5 md:flex-col md:items-center md:text-center" data-langkah>
            <span class="bulat grid h-14 w-14 shrink-0 place-items-center rounded-full border-2 border-biru-100 bg-white text-lg font-extrabold text-biru-700 shadow-sm">{{ $i + 1 }}</span>
            <div>
              <h3 class="font-bold text-biru-950 md:mt-3">{{ $t }}</h3>
              <p class="mt-1 text-sm text-slate-500">{{ $d }}</p>
            </div>
          </li>
        @endforeach
      </ol>
    </div>
  </div>
</section>

<!-- ================= STRUKTUR ORGANISASI ================= -->
<section id="struktur" class="bg-gradient-to-b from-white via-biru-50/60 to-white py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="mx-auto flex max-w-2xl flex-col items-center text-center" data-reveal="naik">
      {!! label_bagian('Struktur Organisasi') !!}
      <h2 class="mt-4 text-4xl font-extrabold text-biru-950 sm:text-5xl">Perangkat {{ kel('nama') }}</h2>
      <p class="mt-3 text-slate-600">Orang-orang yang melayani warga setiap hari di kantor kelurahan.</p>
      @php
        $totalPegawai = $statistikPegawai['total_individu'] ?: ((int) kel('pegawai_pimpinan', 0) + array_sum(array_map(fn ($x) => (int) ($x['pegawai'] ?? 0), kel('seksi'))));
      @endphp
      @if ($totalPegawai)
        <div class="mt-6 flex flex-wrap justify-center gap-2 text-sm">
          <span class="rounded-full bg-biru-700 px-4 py-1.5 font-bold text-white">{{ $totalPegawai }} pegawai</span>
          @if (!empty($statistikPegawai['total_individu']))
            <span class="rounded-full bg-white px-4 py-1.5 font-semibold text-biru-800 ring-1 ring-biru-200">PNS {{ $statistikPegawai['pns'] }}</span>
            <span class="rounded-full bg-white px-4 py-1.5 font-semibold text-biru-800 ring-1 ring-biru-200">PPPK PW {{ $statistikPegawai['pppk_pw'] }}</span>
          @endif
          @foreach (kel('seksi') as $seksi)
            @if (!empty($seksi['pegawai']))<span class="rounded-full bg-white px-4 py-1.5 font-semibold text-biru-800 ring-1 ring-biru-200">{{ $seksi['nama'] }} {{ $seksi['pegawai'] }}</span>@endif
          @endforeach
        </div>
      @endif
    </div>

    <div class="mt-14 flex flex-col items-center">
      @if ($struktur['pimpinan'])
        <div data-reveal="zoom">{!! kartu_pejabat($struktur['pimpinan'], true) !!}</div>
        <span class="h-10 w-0.5 bg-biru-200"></span>
      @endif

      @if ($struktur['sekretaris'])
        <div class="relative grid w-full max-w-3xl items-center gap-6 md:grid-cols-2">
          <div class="flex justify-center md:justify-end" data-reveal="zoom" data-delay="80">
            <div class="flex w-full max-w-[270px] flex-col items-center rounded-2xl border-2 border-dashed border-biru-200 bg-white/80 p-5 text-center">
              <span class="grid h-12 w-12 place-items-center rounded-full bg-biru-50 text-biru-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.4-1.8M9 20H2v-2a4 4 0 017-2.6M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              </span>
              <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-biru-700">Kelompok / Jabatan Fungsional</p>
              <p class="mt-1 text-xs text-slate-500">Unsur Fungsional Kelurahan</p>
            </div>
          </div>
          <div class="flex justify-center md:justify-start" data-reveal="zoom" data-delay="120">
            {!! kartu_pejabat($struktur['sekretaris']) !!}
          </div>
        </div>
        @if ($struktur['seksi'])<span class="h-10 w-0.5 bg-biru-200"></span>@endif
      @endif

      <div class="relative w-full">
        <!-- garis mendatar penghubung para kasi (layar besar) -->
        @if (count($struktur['seksi']) > 1)<div class="absolute top-0 hidden h-0.5 bg-biru-200 lg:block" style="left: {{ $tepi }}%; right: {{ $tepi }}%"></div>@endif
        <div class="grid justify-items-center gap-6 sm:grid-cols-2 lg:grid-cols-{{ max(1, min(4, count($struktur['seksi']))) }}">
          @foreach ($struktur['seksi'] as $i => $p)
            <div class="relative flex w-full flex-col items-center lg:pt-10" data-reveal="naik" data-delay="{{ 150 + $i * 100 }}">
              <span class="absolute top-0 hidden h-10 w-0.5 bg-biru-200 lg:block"></span>
              {!! kartu_pejabat($p) !!}
            </div>
          @endforeach
        </div>
      </div>

      <div class="mt-12 text-center" data-reveal="naik">
        <a href="{{ url('struktur') }}" class="inline-flex items-center gap-2 rounded-full border-2 border-biru-700 px-7 py-3 text-sm font-semibold text-biru-700 transition hover:bg-biru-700 hover:text-white">
          Lihat Seluruh Perangkat Kelurahan ({{ $totalPegawai }} Pegawai) <span>&rarr;</span>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ================= BERITA & KEGIATAN ================= -->
<section id="berita" class="py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end" data-reveal="naik">
      <div>
        {!! label_bagian('Berita & Kegiatan') !!}
        <h2 class="mt-4 text-4xl font-extrabold text-biru-950 sm:text-5xl">Kabar terbaru<br class="hidden sm:block"> dari kelurahan</h2>
      </div>
      <div class="max-w-sm">
        <p class="text-slate-600">Pengumuman, kegiatan warga, dan informasi penting di lingkungan {{ kel('nama') }}.</p>
        <a href="{{ url('berita') }}" class="mt-2 inline-block text-sm font-bold text-biru-700 hover:underline">Lihat semua berita &rarr;</a>
      </div>
    </div>

    @php $warnaKategori = WARNA_KATEGORI; @endphp
    @if (!$berita)<p class="mt-10 rounded-2xl border-2 border-dashed border-slate-200 p-10 text-center text-slate-500">Belum ada berita.</p>@endif
    <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      @foreach ($berita as $i => $b)
        @php
          $w = $warnaKategori[$b['kategori']] ?? $warnaKategori['Berita'];
          $adaGambar = gambar_publik_ada($b['gambar']);
        @endphp
        <article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-reveal="naik" data-delay="{{ $i * 100 }}">
          <div class="relative aspect-[16/10] overflow-hidden">
            @if ($adaGambar)
              <img src="{{ asset($b['gambar']) }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @else
              <div class="grid h-full w-full place-items-center bg-gradient-to-br {{ $w['latar'] }} transition duration-500 group-hover:scale-105">
                <svg class="h-16 w-16 text-white/80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $w['ikon'] }}"/></svg>
              </div>
            @endif
            <span class="absolute left-4 top-4 rounded-full {{ $w['chip'] }} px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white">{{ $b['kategori'] }}</span>
          </div>
          <div class="flex flex-1 flex-col p-6">
            <time class="text-xs font-semibold text-slate-400" datetime="{{ $b['tanggal'] }}">{{ tanggal_indo($b['tanggal']) }}</time>
            <h3 class="mt-2 text-lg font-bold leading-snug text-biru-950 group-hover:text-biru-700">{{ $b['judul'] }}</h3>
            <p class="mt-2 line-clamp-3 text-sm text-slate-500">{{ $b['ringkas'] }}</p>
            <button type="button" data-buka-berita="{{ $i }}" class="mt-auto inline-flex items-center gap-2 pt-5 text-sm font-bold text-biru-700">
              Baca selengkapnya <span class="transition group-hover:translate-x-1">&rarr;</span>
            </button>
          </div>
        </article>

        <!-- isi lengkap (ditampilkan di jendela pop-up) -->
        <template id="berita-{{ $i }}">
          <span class="inline-block rounded-full {{ $w['chip'] }} px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white">{{ $b['kategori'] }}</span>
          <h3 class="mt-3 text-2xl font-extrabold leading-tight text-biru-950">{{ $b['judul'] }}</h3>
          <p class="mt-1 text-sm text-slate-400">{{ tanggal_indo($b['tanggal']) }}</p>
          @if ($adaGambar)<img src="{{ asset($b['gambar']) }}" alt="" class="mt-5 w-full rounded-xl">@endif
          <div class="mt-5 space-y-4 leading-relaxed text-slate-700">
            @foreach (preg_split('/\n\s*\n/', $b['isi']) as $par)<p>{{ trim($par) }}</p>@endforeach
          </div>
        </template>
      @endforeach
    </div>
  </div>
</section>

<!-- Jendela pop-up berita -->
<dialog id="dialog-berita" class="w-[min(680px,92vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-biru-950/60 backdrop:backdrop-blur-sm">
  <div class="relative max-h-[85vh] overflow-y-auto p-7 sm:p-9">
    <form method="dialog" class="absolute right-4 top-4">
      <button class="grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-xl text-slate-500 hover:bg-slate-200" aria-label="Tutup">&times;</button>
    </form>
    <div data-isi-berita></div>
  </div>
</dialog>

<!-- ================= AJAKAN ================= -->
<section class="px-5 pb-10 sm:px-8">
  <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-gradient-to-r from-biru-900 via-biru-500 to-biru-900 px-8 py-14 text-white sm:px-14" data-reveal="zoom">
    <div class="kisi absolute inset-0"></div>
    <div class="absolute left-1/2 top-1/2 h-72 w-72 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white/30 blur-3xl"></div>
    <div class="relative flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
      <div>
        <h2 class="text-3xl font-extrabold sm:text-4xl">Siap mengurus surat?</h2>
        <p class="mt-3 max-w-xl text-white/85">Daftar sekali, ajukan kapan saja. Datang ke kantor hanya untuk mengambil surat yang sudah jadi.</p>
      </div>
      <a href="{{ $tujuanAjukan }}" data-magnet class="inline-flex shrink-0 items-center gap-3 rounded-full bg-white px-8 py-4 font-bold text-biru-800 shadow-2xl hover:bg-biru-50">
        {{ $u ? 'Buka Dasbor' : 'Daftar Sekarang' }} <span>&rarr;</span>
      </a>
    </div>
  </div>
</section>

<!-- ================= KONTAK ================= -->
<section id="kontak" class="relative mt-14 overflow-hidden bg-gradient-to-b from-biru-900 to-biru-950 py-20 text-white">
  <div class="kisi absolute inset-0"></div>
  <div class="relative mx-auto grid max-w-7xl gap-12 px-5 sm:px-8 lg:grid-cols-2">
    <div data-reveal="kiri">
      {!! label_bagian('Kontak & Jam Layanan', true) !!}
      <h2 class="mt-4 text-4xl font-extrabold sm:text-5xl">Kunjungi kami</h2>
      <p class="mt-4 max-w-md text-white/70">Pengajuan online bisa kapan saja. Pengambilan surat mengikuti jam kantor berikut.</p>
      <dl class="mt-8 divide-y divide-white/10 rounded-2xl border border-white/10 bg-white/5 px-6">
        @foreach (kel('jam_layanan') as $hari => $jam)
          <div class="flex justify-between py-4 text-sm"><dt class="text-white/70">{{ $hari }}</dt><dd class="font-semibold {{ $jam === 'Tutup' ? 'text-white/40' : 'text-white' }}">{{ $jam }}</dd></div>
        @endforeach
      </dl>
    </div>
    <div class="grid content-start gap-4 sm:grid-cols-2" data-reveal="kanan">
      {{-- Alamat + peta Google Maps (di atas Telepon & Email) --}}
      <div class="overflow-hidden rounded-2xl border border-white/10 bg-white/5 sm:col-span-2">
        @if (kel('maps_embed'))
          <iframe src="{{ kel('maps_embed') }}" title="Lokasi {{ kel('nama') }} di Google Maps" class="block h-56 w-full sm:h-64" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        @endif
        <div class="flex flex-col items-start justify-between gap-4 p-6 sm:flex-row sm:items-center">
          <div class="flex items-start gap-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10 text-langit-300">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11zm0-8a3 3 0 100-6 3 3 0 000 6z"/></svg>
            </span>
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[.2em] text-white/50">Alamat</p>
              <p class="mt-1 break-words font-semibold">{{ kel('alamat') }}</p>
            </div>
          </div>
          @if (kel('maps_url'))
            <a href="{{ kel('maps_url') }}" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-biru-800 hover:bg-biru-50">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11zm0-8a3 3 0 100-6 3 3 0 000 6z"/></svg>
              Buka di Google Maps
            </a>
          @endif
        </div>
      </div>
      @foreach ([['Telepon', kel('telepon'), 'M3 5a2 2 0 012-2h3l2 5-2.5 1.5a11 11 0 005 5L14 12l5 2v3a2 2 0 01-2 2A16 16 0 013 5z'],
                      ['Email', kel('email'), 'M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z']] as [$k, $v, $ikon])
        <div class="rounded-2xl border border-white/10 bg-white/5 p-6 transition hover:border-white/30 hover:bg-white/10">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-white/10 text-langit-300">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/></svg>
          </span>
          <p class="mt-4 text-[11px] font-semibold uppercase tracking-[.2em] text-white/50">{{ $k }}</p>
          <p class="mt-1 break-words font-semibold">{{ $v }}</p>
        </div>
      @endforeach
      <a href="https://wa.me/{{ kel('wa') }}" target="_blank" rel="noopener" data-magnet class="flex items-center justify-center gap-2 rounded-2xl bg-white p-5 font-bold text-biru-800 hover:bg-biru-50 sm:col-span-2">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.5.1.7-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.2 1.2z"/></svg>
        Tanya lewat WhatsApp
      </a>
    </div>
  </div>
</section>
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
