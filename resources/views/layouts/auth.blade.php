{{--
  Tampilan halaman login/daftar/lupa sandi/reset sandi.
  Latar gradasi lembut dengan gelombang, nama kelurahan besar di kiri,
  dan kartu formulir kaca (glass) di kanan.
--}}
@include('partials.head')
<body class="min-h-screen overflow-x-hidden bg-biru-50 font-sans text-slate-800 antialiased">
<style>
  /* Gelombang latar */
  .ombak{animation:ombak 14s ease-in-out infinite alternate}
  @keyframes ombak{from{transform:translateX(0)}to{transform:translateX(-4%)}}

  /* Kertas surat melayang pelan */
  .kertas{animation:kertas 7s ease-in-out infinite}
  @keyframes kertas{0%,100%{transform:rotate(-2deg) translateY(0)}50%{transform:rotate(-1deg) translateY(-8px)}}

  /* Siklus 8 detik: Diajukan -> Diperiksa -> Siap diambil + stempel */
  .isi-progres{animation:isiProgres 8s ease-in-out infinite}
  @keyframes isiProgres{0%,8%{width:0}30%,40%{width:50%}62%,94%{width:100%}100%{width:0}}
  .titik-2{animation:titik2 8s infinite}
  .titik-3{animation:titik3 8s infinite}
  @keyframes titik2{0%,29%{background:#fff;border-color:#cbd5e1;color:#94a3b8}31%,95%{background:#2563eb;border-color:#2563eb;color:#fff}100%{background:#fff;border-color:#cbd5e1;color:#94a3b8}}
  @keyframes titik3{0%,61%{background:#fff;border-color:#cbd5e1;color:#94a3b8}63%,95%{background:#2563eb;border-color:#2563eb;color:#fff}100%{background:#fff;border-color:#cbd5e1;color:#94a3b8}}
  .stempel{opacity:0;animation:stempel 8s cubic-bezier(.2,.8,.2,1) infinite}
  @keyframes stempel{0%,64%{opacity:0;transform:rotate(-14deg) scale(1.9)}70%{opacity:.95;transform:rotate(-14deg) scale(.92)}74%,94%{opacity:.9;transform:rotate(-14deg) scale(1)}100%{opacity:0;transform:rotate(-14deg) scale(1)}}
  .tanda-tangan{stroke-dasharray:140;stroke-dashoffset:140;animation:ttd 8s ease-in-out infinite}
  @keyframes ttd{0%,40%{stroke-dashoffset:140}60%,95%{stroke-dashoffset:0}100%{stroke-dashoffset:140}}

  @media (prefers-reduced-motion:reduce){
    .ombak,.kertas,.isi-progres,.titik-2,.titik-3,.stempel,.tanda-tangan{animation:none}
    .stempel{opacity:.9;transform:rotate(-14deg)}.tanda-tangan{stroke-dashoffset:0}.isi-progres{width:100%}
  }
</style>

<div class="relative flex min-h-screen flex-col">

  <!-- ============ Latar: gradasi + cahaya + gelombang ============ -->
  <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-gradient-to-br from-biru-100 via-white to-indigo-100"></div>
    <div class="absolute -left-40 top-1/4 h-[34rem] w-[34rem] rounded-full bg-biru-300/40 blur-3xl"></div>
    <div class="absolute -right-24 -top-24 h-[28rem] w-[28rem] rounded-full bg-indigo-200/50 blur-3xl"></div>
    <div class="absolute bottom-0 left-1/3 h-80 w-80 rounded-full bg-violet-200/40 blur-3xl"></div>

    <svg class="ombak absolute -bottom-6 left-0 h-[58%] w-[108%]" viewBox="0 0 1440 600" preserveAspectRatio="none">
      <defs>
        <linearGradient id="ombak1" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0" stop-color="#bfdbfe" stop-opacity=".9"/>
          <stop offset=".5" stop-color="#c7d2fe" stop-opacity=".9"/>
          <stop offset="1" stop-color="#e0e7ff" stop-opacity=".6"/>
        </linearGradient>
        <linearGradient id="ombak2" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0" stop-color="#93c5fd" stop-opacity=".55"/>
          <stop offset=".55" stop-color="#a5b4fc" stop-opacity=".65"/>
          <stop offset="1" stop-color="#ffffff" stop-opacity=".3"/>
        </linearGradient>
        <linearGradient id="ombak3" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stop-color="#ffffff" stop-opacity=".9"/>
          <stop offset="1" stop-color="#eff6ff" stop-opacity="1"/>
        </linearGradient>
      </defs>
      <path d="M0 260C220 170 420 140 640 230s420 160 800 30V600H0z" fill="url(#ombak1)"/>
      <path d="M0 330C260 250 470 260 700 340s450 120 740-10V600H0z" fill="url(#ombak2)"/>
      <path d="M0 430c240-50 480-40 720 10s480 60 720 0V600H0z" fill="url(#ombak3)"/>
    </svg>
  </div>

  <!-- ============ Atas: nama kelurahan ============ -->
  <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6">
    <a href="{{ url('/') }}" class="text-lg font-extrabold uppercase tracking-tight text-biru-800">{{ kel('nama') }}</a>
    <a href="{{ url('/') }}" class="text-sm font-semibold text-slate-600 transition hover:text-biru-700">&larr; Beranda</a>
  </header>

  <!-- ============ Isi: nama besar (kiri) + kartu formulir (kanan) ============ -->
  <main class="relative z-10 mx-auto grid w-full max-w-6xl flex-1 items-center gap-12 px-6 pb-14 lg:grid-cols-[1fr_440px]">

    <section class="hidden lg:block">
      <h2 class="max-w-md bg-gradient-to-r from-biru-950 via-biru-700 to-indigo-500 bg-clip-text pb-1 text-5xl font-extrabold leading-tight tracking-tight text-transparent">
        Surat resmi,<br>cukup dari HP.
      </h2>

      <!-- Ilustrasi: surat keterangan yang diproses lalu distempel -->
      <div class="relative mt-10 w-[430px]">
        <!-- kertas di belakang -->
        <div class="absolute inset-x-6 bottom-12 top-4 rotate-3 rounded-2xl bg-white/50 shadow-lg ring-1 ring-white"></div>

        <!-- kertas depan -->
        <div class="kertas relative rounded-2xl bg-white p-6 shadow-[0_30px_60px_-25px_rgba(30,58,138,.45)] ring-1 ring-slate-100">
          <!-- kop surat -->
          <div class="border-b-2 border-double border-slate-300 pb-3 text-center leading-tight">
            <p class="text-[9px] font-semibold uppercase tracking-wider text-slate-500">Pemerintah Kabupaten Bangkalan</p>
            <p class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800">{{ kel('nama') }}</p>
          </div>
          <p class="mt-3 text-center text-[11px] font-bold uppercase tracking-widest text-slate-800 underline underline-offset-2">Surat Keterangan</p>
          <p class="text-center text-[9px] text-slate-400">Nomor: 470 / 128 / 2026</p>

          <!-- baris isi surat -->
          <div class="mt-4 space-y-2">
            <div class="h-1.5 w-11/12 rounded bg-slate-200"></div>
            <div class="h-1.5 w-full rounded bg-slate-200"></div>
            <div class="h-1.5 w-4/5 rounded bg-slate-200"></div>
            <div class="mt-3 grid grid-cols-[70px_1fr] gap-x-3 gap-y-1.5">
              <div class="h-1.5 rounded bg-slate-300"></div><div class="h-1.5 w-2/3 rounded bg-biru-200"></div>
              <div class="h-1.5 rounded bg-slate-300"></div><div class="h-1.5 w-1/2 rounded bg-biru-200"></div>
              <div class="h-1.5 rounded bg-slate-300"></div><div class="h-1.5 w-3/4 rounded bg-biru-200"></div>
            </div>
            <div class="h-1.5 w-full rounded bg-slate-200"></div>
          </div>

          <!-- tanda tangan + stempel -->
          <div class="relative mt-4 flex justify-end">
            <div class="relative w-40 text-center">
              <p class="text-[9px] text-slate-500">Lurah {{ nama_pendek() }},</p>
              <svg class="mx-auto h-9 w-28 text-biru-900" viewBox="0 0 120 36" fill="none">
                <path class="tanda-tangan" d="M6 26c10-14 16-18 20-10s-6 14 2 10 12-20 18-14-4 16 4 12 10-12 16-10 4 8 12 4 14-8 30-6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              </svg>
              <div class="mx-auto h-px w-28 bg-slate-300"></div>
              <p class="mt-1 text-[9px] font-semibold text-slate-600">NIP. 19xx xxxx xxxx</p>

              <!-- stempel -->
              <div class="stempel absolute -left-6 -top-3 grid h-[74px] w-[74px] place-items-center rounded-full border-[3px] border-biru-600/80 text-biru-600/90">
                <div class="grid h-[58px] w-[58px] place-items-center rounded-full border border-biru-600/70 text-center leading-none">
                  <span class="text-[7px] font-extrabold uppercase">Kelurahan<br><span class="text-[9px]">{{ mb_strtoupper(nama_pendek()) }}</span><br>★</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- pelacak status -->
        <div class="relative mx-auto -mt-5 w-[88%] rounded-2xl bg-white/90 px-6 py-4 shadow-xl ring-1 ring-slate-100 backdrop-blur">
          <div class="relative">
            <div class="absolute left-3 right-3 top-3 h-0.5 bg-slate-200"></div>
            <div class="absolute left-3 right-3 top-3 h-0.5"><div class="isi-progres h-full rounded bg-biru-600"></div></div>
            <div class="relative flex justify-between text-center text-[10px] font-semibold">
              <div class="flex w-16 flex-col items-center gap-1.5 -ml-5 first:ml-0">
                <span class="grid h-6 w-6 place-items-center rounded-full border-2 border-biru-600 bg-biru-600 text-[10px] text-white">1</span>
                <span class="text-slate-600">Diajukan</span>
              </div>
              <div class="flex w-16 flex-col items-center gap-1.5">
                <span class="titik-2 grid h-6 w-6 place-items-center rounded-full border-2 text-[10px]">2</span>
                <span class="text-slate-600">Diperiksa</span>
              </div>
              <div class="flex w-16 flex-col items-center gap-1.5 -mr-5">
                <span class="titik-3 grid h-6 w-6 place-items-center rounded-full border-2 text-[10px]">3</span>
                <span class="text-slate-600">Siap diambil</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Kartu formulir -->
    <div class="mx-auto w-full max-w-md rounded-2xl border border-white/80 bg-white/75 p-7 shadow-[0_30px_70px_-30px_rgba(30,58,138,.45)] backdrop-blur-xl sm:p-9 lg:max-w-none">
      @include('partials.alerts')
      @yield('isi')
    </div>
  </main>

  <footer class="relative z-10 pb-6 text-center text-xs text-slate-500">
    &copy; {{ date('Y') }} {{ kel('nama') }} · {{ kel('wilayah') }}
  </footer>
</div>
<script src="{{ asset('assets/js/app.js') }}?v={{ @filemtime(public_path('assets/js/app.js')) }}" nonce="{{ csp_nonce() }}"></script>
</body>
</html>
