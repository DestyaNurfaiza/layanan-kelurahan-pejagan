{{-- Satu kartu surat (beranda & halaman Semua surat). Butuh: $l, $i --}}
        <article class="kartu relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-8" data-tilt data-reveal="naik" data-delay="{{ ($i % 3) * 100 }}" data-kartu-seksi="{{ $l['seksi'] }}">
          <div class="flex items-start justify-between">
            <span class="ikon-kartu grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-biru-500 to-biru-800 text-white shadow-lg shadow-biru-600/30">
              <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $l['ikon'] }}"/></svg>
            </span>
            <span class="text-sm font-bold text-slate-300">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
          </div>
          <p class="mt-6 text-[11px] font-bold uppercase tracking-wider text-biru-500">{{ nama_seksi($l['seksi']) }}</p>
          <h3 class="mt-1 text-lg font-bold text-biru-950">{{ $l['nama'] }}</h3>
          <p class="mt-2 text-sm text-slate-500">{{ $l['ringkas'] }}</p>
          @include('partials.info-nikah', ['layanan' => $l])
          <ul class="mt-5 space-y-2.5 border-t border-slate-100 pt-5 text-sm text-slate-600">
            @foreach (parse_syarat($l['syarat']) as $sy)
              <li class="flex gap-2.5"><svg class="mt-0.5 h-4 w-4 shrink-0 text-biru-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 13l4 4L19 7"/></svg>{{ $sy['label'] }}</li>
            @endforeach
          </ul>
          @if ($formulir = formulir_layanan($l['slug']))
            <a href="{{ asset($formulir) }}" target="_blank" rel="noopener" class="mt-4 text-xs font-semibold text-emerald-700 hover:underline">⬇ Unduh formulir kosong</a>
          @endif
          <a href="{{ url('warga/ajukan?layanan=' . $l['id']) }}" class="mt-auto inline-flex items-center gap-2 pt-7 text-sm font-bold text-biru-700">
            Ajukan sekarang <span class="panah">&rarr;</span>
          </a>
        </article>
