{{-- Bagan organisasi bersama. Node tanpa data tidak ditampilkan. --}}
@php
    $pimpinan = $struktur['pimpinan'] ?? null;
    $sekretaris = $struktur['sekretaris'] ?? null;
    $kepalaSeksi = $struktur['seksi'] ?? [];
    $jumlahSeksi = count($kepalaSeksi);
    $pakaiAnimasi = $pakaiAnimasi ?? false;
@endphp

<style>
  .bagan-pejagan { width: 100%; display: flex; flex-direction: column; align-items: center; }
  .bagan-pejagan__node { display: flex; justify-content: center; min-width: 0; width: 100%; }
  .bagan-pejagan__garis { width: 2px; height: 40px; flex: none; background: #bfdbfe; }
  .bagan-pejagan__cabang { position: relative; width: 100%; }
  .bagan-pejagan__seksi { display: grid; grid-template-columns: 1fr; gap: 0; justify-items: center; }
  .bagan-pejagan__seksi-item { display: flex; flex-direction: column; align-items: center; width: 100%; min-width: 0; }
  .bagan-pejagan__seksi-item::before { content: ''; display: block; width: 2px; height: 32px; background: #bfdbfe; }
  .bagan-pejagan__seksi-item:first-child::before { display: none; }
  .bagan-pejagan__lintang { display: none; }
  @media (min-width: 1024px) {
    .bagan-pejagan__seksi { grid-template-columns: repeat(var(--jumlah-seksi), minmax(0, 1fr)); gap: 24px; }
    .bagan-pejagan__lintang {
      display: block; position: absolute; top: 0; height: 2px; background: #bfdbfe;
      left: calc(50% / var(--jumlah-seksi)); right: calc(50% / var(--jumlah-seksi));
    }
      .bagan-pejagan__seksi-item::before { display: block; height: 40px; }
  }
</style>

<div class="bagan-pejagan">
  @if ($pimpinan)
    <div class="bagan-pejagan__node" @if ($pakaiAnimasi) data-reveal="zoom" @endif>
      {!! kartu_pejabat($pimpinan, true) !!}
    </div>
  @endif

  @if ($sekretaris)
    @if ($pimpinan)<span class="bagan-pejagan__garis" aria-hidden="true"></span>@endif
    <div class="bagan-pejagan__node" @if ($pakaiAnimasi) data-reveal="zoom" data-delay="80" @endif>
      <div class="grid w-full max-w-3xl justify-items-center gap-6 md:grid-cols-2">
        <div class="flex w-full max-w-[270px] flex-col items-center justify-center rounded-2xl border-2 border-dashed border-biru-200 bg-white p-5 text-center">
          <p class="text-[11px] font-bold uppercase tracking-wider text-biru-700">Kelompok / Jabatan Fungsional</p>
          <p class="mt-1 text-xs text-slate-500">Unsur Fungsional Kelurahan</p>
        </div>
        {!! kartu_pejabat($sekretaris) !!}
      </div>
    </div>
  @endif

  @if ($jumlahSeksi > 0)
    @if ($pimpinan || $sekretaris)
      <span class="bagan-pejagan__garis" aria-hidden="true"></span>
    @endif
    <div class="bagan-pejagan__cabang" style="--jumlah-seksi: {{ $jumlahSeksi }};">
      @if ($jumlahSeksi > 1)
        <span class="bagan-pejagan__lintang" aria-hidden="true"></span>
      @endif
      <div class="bagan-pejagan__seksi">
        @foreach ($kepalaSeksi as $i => $pejabat)
          <div class="bagan-pejagan__seksi-item" @if ($pakaiAnimasi) data-reveal="naik" data-delay="{{ 150 + $i * 100 }}" @endif>
            {!! kartu_pejabat($pejabat) !!}
          </div>
        @endforeach
      </div>
    </div>
  @endif
</div>
