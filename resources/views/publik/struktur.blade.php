{{-- STRUKTUR ORGANISASI & PERANGKAT KELURAHAN (/struktur) --}}
@include('partials.head')
<body class="bg-white font-sans text-slate-800 antialiased">
<div id="progres"></div>
@include('partials.nav_publik')

<main class="min-h-screen bg-gradient-to-b from-biru-50/70 via-white to-white pb-20 pt-28">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <a href="{{ url('/') }}#struktur" class="text-sm font-semibold text-biru-700 hover:underline">&larr; Kembali ke beranda</a>

    <div class="mx-auto mt-4 max-w-3xl text-center">
      {!! label_bagian('Struktur Organisasi') !!}
      <h1 class="mt-3 text-3xl font-extrabold text-biru-950 sm:text-5xl">Perangkat {{ kel('nama') }}</h1>
      <p class="mt-3 text-slate-600">{{ kel('wilayah') }}</p>
    </div>

    <!-- Bagian 1: Bagan Organisasi Hierarkis -->
    <div class="mt-10 flex flex-col items-center">
      @if ($struktur['pimpinan'])
        <div>{!! kartu_pejabat($struktur['pimpinan'], true) !!}</div>
        <span class="h-10 w-0.5 bg-biru-200"></span>
      @endif

      @if ($struktur['sekretaris'])
        <div class="relative grid w-full max-w-3xl items-center gap-6 md:grid-cols-2">
          <div class="flex justify-center md:justify-end">
            <div class="flex w-full max-w-[270px] flex-col items-center rounded-2xl border-2 border-dashed border-biru-200 bg-white/80 p-5 text-center">
              <span class="grid h-12 w-12 place-items-center rounded-full bg-biru-50 text-biru-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.4-1.8M9 20H2v-2a4 4 0 017-2.6M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              </span>
              <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-biru-700">Kelompok / Jabatan Fungsional</p>
              <p class="mt-1 text-xs text-slate-500">Unsur Fungsional Kelurahan</p>
            </div>
          </div>
          <div class="flex justify-center md:justify-start">
            {!! kartu_pejabat($struktur['sekretaris']) !!}
          </div>
        </div>
        @if ($struktur['seksi'])<span class="h-10 w-0.5 bg-biru-200"></span>@endif
      @endif

      <div class="relative w-full">
        @if (count($struktur['seksi']) > 1)<div class="absolute top-0 hidden h-0.5 bg-biru-200 lg:block" style="left: {{ $tepi }}%; right: {{ $tepi }}%"></div>@endif
        <div class="grid justify-items-center gap-6 sm:grid-cols-2 lg:grid-cols-{{ max(1, min(4, count($struktur['seksi']))) }}">
          @foreach ($struktur['seksi'] as $p)
            <div class="relative flex w-full flex-col items-center lg:pt-10">
              <span class="absolute top-0 hidden h-10 w-0.5 bg-biru-200 lg:block"></span>
              {!! kartu_pejabat($p) !!}
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <!-- Bagian 2: Daftar Perangkat Kelurahan per Unit Kerja -->
    <div class="mt-20 space-y-12">
      <div class="text-center">
        <h2 class="text-2xl font-extrabold text-biru-950 sm:text-3xl">Daftar Perangkat Kelurahan per Unit Kerja</h2>
        <p class="mt-1 text-sm text-slate-500">Menampilkan seluruh {{ $statistikPegawai['total_individu'] }} individu unik beserta status kepegawaian dan jabatan rangkapnya.</p>
      </div>

      @foreach ($perUnit as $unitKey => $anggota)
        <div>
          <h3 class="flex items-center gap-3 text-sm font-bold uppercase tracking-wider text-biru-700">
            {{ UNIT_KERJA_PEJABAT[$unitKey] ?? ucfirst($unitKey) }} ({{ count($anggota) }})
            <span class="h-px flex-1 bg-biru-100"></span>
          </h3>
          <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($anggota as $p)
              <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-start gap-4">
                  <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-biru-50 text-base font-bold text-biru-700 ring-2 ring-biru-100">
                    @if (gambar_publik_ada($p['foto'] ?? null))
                      <img src="{{ asset($p['foto']) }}" alt="{{ $p['nama'] }}" loading="lazy" class="h-full w-full object-cover object-top">
                    @else
                      <span>{{ inisial($p['nama']) }}</span>
                    @endif
                  </div>
                  <div class="min-w-0 flex-1">
                    <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ ($p['status_kepegawaian'] ?? 'PNS') === 'PNS' ? 'bg-biru-50 text-biru-700' : 'bg-emerald-50 text-emerald-700' }}">
                      {{ $p['status_kepegawaian'] ?? 'PNS' }}
                    </span>
                    <h4 class="mt-1 text-sm font-bold leading-snug text-biru-950">{{ $p['nama'] }}</h4>
                    <p class="mt-0.5 text-xs font-semibold text-biru-700">{{ $p['jabatan'] }}</p>
                    @if (!empty($p['pangkat']))
                      <p class="mt-0.5 text-[11px] text-slate-500">{{ $p['pangkat'] }}{{ !empty($p['golongan']) ? ' (' . $p['golongan'] . ')' : '' }}</p>
                    @endif
                    @if (!empty($p['nip']))
                      <p class="mt-0.5 font-mono text-[11px] text-slate-400">NIP. {{ preg_replace('/^NIP\.?\s*/i', '', $p['nip']) }}</p>
                    @endif
                  </div>
                </div>

                @if (!empty($p['jabatan_rangkap']))
                  <div class="mt-3 border-t border-slate-100 pt-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Jabatan Rangkap:</p>
                    @foreach ($p['jabatan_rangkap'] as $jr)
                      <p class="mt-0.5 text-xs font-medium text-slate-700">• {{ $jr['jabatan'] }} ({{ UNIT_KERJA_PEJABAT[$jr['unit_kerja']] ?? $jr['unit_kerja'] }})</p>
                    @endforeach
                  </div>
                @endif
              </article>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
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
