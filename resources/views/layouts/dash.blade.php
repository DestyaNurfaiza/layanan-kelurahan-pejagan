{{--
  Kerangka halaman setelah login (warga & pegawai): sidebar terang + bilah atas.
  Butuh: $u (pengguna), $judul (judul halaman), $aktif (kunci menu yang sedang dibuka).
  Opsional: $segarkan = true -> isi halaman diperbarui otomatis saat ada notifikasi baru.
--}}
@php
  $judulHalaman = $judul ?? '';
  $aktif        = $aktif ?? '';
  $pegawai      = is_pegawai($u);
  $rtrw         = is_rtrw($u);

  $ikon = [
      'dasbor'    => 'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z',
      'pengajuan' => 'M9 12h6m-6 4h6M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z',
      'laporan'   => 'M9 17v-6m4 6V7m4 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z',
      'ajukan'    => 'M12 5v14m-7-7h14',
      'warga'     => 'M17 20h5v-2a3 3 0 00-5.4-1.8M9 20H2v-2a4 4 0 017-2.6M15 7a3 3 0 11-6 0 3 3 0 016 0z',
      'profil'    => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21v-1a6 6 0 0112 0v1',
      'berita'    => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2M7 8h6M7 12h6M7 16h4',
      'layanan'   => 'M4 6h16M4 12h16M4 18h10',
      'struktur'  => 'M12 3v6m0 0H6v4m6-4h6v4M4 13h4v4H4zm12 0h4v4h-4zM10 13h4v4h-4z',
      'akun'      => 'M17 20h5v-2a3 3 0 00-5.4-1.8M9 20H2v-2a4 4 0 017-2.6M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z',
      'notif'     => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1',
      'sandi'     => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
  ];

  if ($pegawai) {
      $menuPanel = [
          'dasbor'    => ['Dasbor', 'pegawai'],
          'pengajuan' => ['Pengajuan surat', 'pegawai/pengajuan'],
          'laporan'   => ['Laporan Pengajuan', 'pegawai/laporan'],
          'berita'    => ['Berita & kegiatan', 'pegawai/berita'],
      ];
      if ($u['role'] === 'admin') {
          $menuPanel += [
              'layanan'  => ['Jenis layanan', 'pegawai/layanan'],
              'struktur' => ['Struktur organisasi', 'pegawai/struktur'],
              'akun'     => ['Kelola akun', 'pegawai/akun'],
          ];
      }
      $jumlahMenunggu = \Illuminate\Support\Facades\DB::table('pengajuan')->whereIn('status', ['diajukan', 'diperiksa'])->count();
      $tombolUtama = ['Periksa antrean', 'pegawai/pengajuan?status=tindakan'];
      $subPanel = $u['role'] === 'admin' ? 'Panel Admin' : 'Panel Pegawai';
      $labelPeran = ucfirst($u['role']);
  } elseif ($rtrw) {
      $menuPanel = [
          'dasbor'    => ['Dasbor', 'rtrw'],
          'warga'     => ['Data Warga', 'rtrw/warga'],
          'ajukan'    => ['Ajukan Surat', 'rtrw/ajukan'],
          'pengajuan' => ['Riwayat Pengajuan', 'rtrw/pengajuan'],
          'laporan'   => ['Laporan Pengajuan', 'rtrw/laporan'],
          'profil'    => ['Profil Saya', 'rtrw/profil'],
      ];
      $jumlahMenunggu = \Illuminate\Support\Facades\DB::table('pengajuan')
          ->where('diajukan_oleh_id', $u['id'])
          ->where('status', 'perbaikan')
          ->count();
      $tombolUtama = ['Ajukan Surat', 'rtrw/ajukan'];
      $wilayahStr = $u['role'] === 'rt'
          ? 'RT ' . ($u['rt'] ?? '-') . ' / RW ' . ($u['rw'] ?? '-')
          : 'RW ' . ($u['rw'] ?? '-');
      $subPanel = label_role($u['role']) . ' · ' . $wilayahStr;
      $labelPeran = $subPanel;
  } else {
      $menuPanel = [
          'dasbor'    => ['Beranda saya', 'warga'],
          'ajukan'    => ['Ajukan surat', 'warga/ajukan'],
          'pengajuan' => ['Pengajuan saya', 'warga/pengajuan'],
          'profil'    => ['Profil', 'warga/profil'],
      ];
      $jumlahMenunggu = 0;
      $tombolUtama = ['Ajukan surat', 'warga/ajukan'];
      $subPanel = 'Layanan Warga';
      $labelPeran = 'Warga';
  }
  $menuPanel['notif'] = ['Notifikasi', 'notifikasi'];
  $menuPanel['sandi'] = ['Ubah Kata Sandi', 'ubah-password'];
@endphp
@include('partials.head')
<body class="min-h-screen bg-[#f4f7ff] font-sans text-slate-800 antialiased">
<style>
  /* Animasi masuk kartu dasbor */
  .muncul{animation:muncul .6s cubic-bezier(.2,.7,.2,1) both;animation-delay:var(--t,0s)}
  @keyframes muncul{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
  .dok-a{animation:apung 5s ease-in-out infinite}.dok-b{animation:apung 6s ease-in-out infinite -2s}.dok-c{animation:apung 5.5s ease-in-out infinite -1s}
  @keyframes apung{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
  @media (prefers-reduced-motion:reduce){.muncul,.dok-a,.dok-b,.dok-c{animation:none}}
</style>
<!-- latar titik-titik halus -->
<div class="pointer-events-none fixed inset-0 bg-[radial-gradient(#dbe4ff_1.2px,transparent_1.2px)] [background-size:22px_22px] opacity-70"></div>

<!-- ======================= SIDEBAR ======================= -->
<div class="fixed inset-0 z-30 hidden bg-biru-950/40 backdrop-blur-sm lg:hidden" data-tutup-sidebar></div>
<aside data-sidebar class="fixed inset-y-0 left-0 z-40 flex w-[264px] -translate-x-full flex-col p-3 transition-transform duration-300 lg:translate-x-0">
  <div class="flex h-full flex-col overflow-hidden rounded-[28px] bg-gradient-to-b from-white via-biru-50 to-indigo-100/70 shadow-[0_20px_50px_-25px_rgba(30,58,138,.45)] ring-1 ring-white">
    <!-- nama kelurahan -->
    <a href="{{ url('/') }}" class="flex items-center gap-3 px-6 pb-4 pt-6">
      <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-biru-500 to-indigo-600 text-sm font-extrabold text-white shadow-md shadow-biru-500/30">{{ mb_substr(nama_pendek(), 0, 1) }}</span>
      <span class="leading-tight">
        <span class="block text-sm font-extrabold uppercase tracking-tight text-biru-900">{{ kel('nama') }}</span>
        <span class="block text-[11px] font-medium text-slate-500">{{ $subPanel }}</span>
      </span>
    </a>

    <!-- tombol utama -->
    <a href="{{ url($tombolUtama[1]) }}" class="mx-4 mt-2 flex items-center justify-between rounded-2xl bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm ring-1 ring-slate-100 transition hover:shadow-md">
      <span class="leading-tight">{{ $tombolUtama[0] }}@if ($jumlahMenunggu)<span class="block text-[11px] font-medium text-amber-600">{{ $jumlahMenunggu }} {{ $rtrw ? 'perbaikan' : 'menunggu' }}</span>@endif</span>
      <span class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-biru-500 to-indigo-600 text-white shadow shadow-biru-500/40">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="{{ $pegawai ? 'M9 5l7 7-7 7' : 'M12 5v14m-7-7h14' }}"/></svg>
      </span>
    </a>

    <!-- menu -->
    <nav class="mt-5 flex-1 space-y-1 overflow-y-auto px-4 text-sm font-medium">
      @foreach ($menuPanel as $kunciMenu => [$labelMenu, $tautanMenu])
        @php $menuAktif = $aktif === $kunciMenu; @endphp
        <a href="{{ url($tautanMenu) }}" class="group flex items-center gap-3 rounded-2xl px-4 py-2.5 transition {{ $menuAktif ? 'bg-gradient-to-r from-biru-500 to-indigo-500 text-white shadow-lg shadow-biru-500/30' : 'text-slate-600 hover:bg-white hover:text-biru-700' }}">
          <svg class="h-5 w-5 shrink-0 {{ $menuAktif ? '' : 'text-slate-400 group-hover:text-biru-600' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon[$kunciMenu] }}"/></svg>
          <span class="flex-1">{{ $labelMenu }}</span>
          @if ($kunciMenu === 'pengajuan' && $jumlahMenunggu > 0)
            <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $menuAktif ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-700' }}">{{ $jumlahMenunggu }}</span>
          @endif
        </a>
      @endforeach
    </nav>

    <!-- kartu bantuan -->
    <div class="relative mx-4 mb-4 mt-4 overflow-hidden rounded-3xl bg-gradient-to-br from-biru-600 via-biru-500 to-indigo-600 p-4 text-white shadow-lg shadow-biru-600/30">
      <span class="absolute -right-6 -top-6 h-20 w-20 rounded-full bg-white/15"></span>
      <span class="absolute -bottom-8 right-6 h-16 w-16 rounded-full bg-white/10"></span>
      <p class="relative text-sm font-bold">{{ $pegawai ? 'Lihat website' : 'Butuh bantuan?' }}</p>
      <p class="relative mt-1 text-[11px] leading-snug text-biru-100">{{ $pegawai ? 'Cek tampilan beranda, berita, dan struktur yang dilihat warga.' : 'Hubungi kantor kelurahan lewat WhatsApp pada jam layanan.' }}</p>
      <a href="{{ $pegawai ? url('/') : 'https://wa.me/' . kel('wa') }}" target="_blank" rel="noopener" class="relative mt-3 inline-block rounded-full bg-white px-4 py-1.5 text-xs font-bold text-biru-700 hover:bg-biru-50">{{ $pegawai ? 'Buka beranda' : 'Chat WhatsApp' }}</a>
    </div>
  </div>
</aside>

<!-- ======================= ISI ======================= -->
<div class="relative flex min-h-screen flex-col lg:pl-[264px]">
  <header class="sticky top-0 z-20 px-3 pt-3 sm:px-5">
    <div class="flex h-16 items-center gap-3 rounded-2xl bg-white/80 px-3 shadow-sm ring-1 ring-white backdrop-blur sm:px-5">
      <button type="button" class="rounded-xl p-2 text-biru-800 hover:bg-biru-50 lg:hidden" data-buka-sidebar aria-label="Buka menu">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <h1 class="truncate text-lg font-bold text-biru-950">{{ $judulHalaman }}</h1>

      @if ($pegawai && in_array($aktif, ['pengajuan', 'layanan'], true))
        @php
          $searchLayanan = $aktif === 'layanan';
          $alamatSearch = $searchLayanan ? 'pegawai/layanan' : 'pegawai/pengajuan';
          $placeholderSearch = $searchLayanan ? 'Cari jenis surat atau layanan…' : 'Cari nama pemohon, NIK, atau kode…';
        @endphp
        <form action="{{ url($alamatSearch) }}" method="get" role="search" aria-label="{{ $searchLayanan ? 'Cari jenis layanan' : 'Cari pengajuan surat' }}" class="ml-4 hidden flex-1 md:block md:max-w-xs">
          @unless ($searchLayanan)<input type="hidden" name="status" value="semua">@endunless
          <label class="flex items-center gap-2 rounded-full bg-slate-100/80 px-4 py-2 text-sm text-slate-500 ring-1 ring-transparent focus-within:bg-white focus-within:ring-biru-200">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
            <input name="cari" type="search" maxlength="100" value="{{ request('cari', '') }}" placeholder="{{ $placeholderSearch }}" aria-label="{{ $placeholderSearch }}" class="w-full bg-transparent text-slate-700 outline-none placeholder:text-slate-400">
          </label>
        </form>
      @endif

      <div class="ml-auto flex items-center gap-2">
        @include('partials.lonceng')
        <div class="hidden items-center gap-3 rounded-full py-1 pl-1 pr-3 sm:flex">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-biru-400 to-indigo-600 text-xs font-bold text-white ring-2 ring-white">{{ inisial($u['nama']) }}</span>
          <span class="leading-tight"><span class="block max-w-[140px] truncate text-sm font-semibold text-slate-800">{{ $u['nama'] }}</span><span class="block text-[11px] text-slate-500">{{ $labelPeran }}</span></span>
        </div>
        <form method="post" action="{{ url('logout') }}">@csrf
          <button class="grid h-10 w-10 place-items-center rounded-full text-slate-500 transition hover:bg-red-50 hover:text-red-600" title="Keluar" aria-label="Keluar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17l5-5-5-5M20 12H9M12 21H6a2 2 0 01-2-2V5a2 2 0 012-2h6"/></svg>
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="flex-1 px-3 py-5 sm:px-5"@if (!empty($segarkan)) data-segarkan @endif>
    @include('partials.alerts')
    @yield('isi')
  </main>
</div>
<!-- wadah pop-up notifikasi baru (di luar header supaya posisinya pas di pojok kanan bawah) -->
<div data-toast-wadah class="pointer-events-none fixed bottom-5 right-5 z-[70] flex w-[min(22rem,calc(100vw-2.5rem))] flex-col gap-3"></div>
<script src="{{ asset('assets/js/app.js') }}?v={{ @filemtime(public_path('assets/js/app.js')) }}" nonce="{{ csp_nonce() }}"></script>
</body>
</html>
