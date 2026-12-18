{{--
  CETAK SURAT (ukuran A4), mengikuti format surat Kelurahan Pejagan:
  kop + logo, judul, nomor, data pemohon, isi (dari template layanan), penutup, tanda tangan.
  - jenis "keterangan": ditandatangani Lurah (+ "Mengetahui, Camat" kalau diisi di layanan)
  - jenis "pernyataan": ditandatangani pemohon di atas materai, diketahui Lurah (+ Camat), plus saksi kalau ada
  - jenis "rekomendasi": ditandatangani pemohon dan Lurah (+ "Mengetahui" Danramil/Camat), seperti surat ijin keramaian
  Pejabat "Mengetahui" lebih dari satu ditulis dengan titik koma: "KOMANDAN KORAMIL 0829-01/KOTA; CAMAT BANGKALAN".
  Tekan "Cetak" atau Ctrl+P.
--}}
@php
  $pernyataan = ($p['jenis'] ?? 'keterangan') === 'pernyataan';
  $mengetahui = daftar_mengetahui($p['mengetahui'] ?? '');
  $rekomendasi = ($p['jenis'] ?? '') === 'rekomendasi';
  $jabatanLurah = mb_strtoupper($lurah['jabatan'] . ' ' . $namaPendek);
  $tanggal = kel('kota_surat') . ', ' . tanggal_indo($p['tanggal_surat']);
  // "surat keterangan", "surat pengantar", "surat rekomendasi", ...
  $sebutan = preg_match('/^surat\s+(keterangan|pengantar|rekomendasi|pernyataan|persetujuan)/i', $p['nama_layanan'], $m)
      ? 'surat ' . strtolower($m[1]) : 'surat keterangan';
  $kami = $pernyataan && str_starts_with(ltrim((string) $p['template']), 'Kami');
  $saksi = array_values(array_filter([
      is_string($p['isian']['saksi_1'] ?? null) ? trim($p['isian']['saksi_1']) : '',
      is_string($p['isian']['saksi_2'] ?? null) ? trim($p['isian']['saksi_2']) : '',
  ]));
  $warga = ($p['pemohon']['kewarganegaraan'] ?? '') === 'WNI' ? 'Indonesia' : ($p['pemohon']['kewarganegaraan'] ?? '-');
  $data = [
      'N a m a'                  => mb_strtoupper($p['pemohon']['nama'] ?? ''),
      'Tempat dan Tanggal Lahir' => $p['pemohon']['tempat_tanggal_lahir'] ?? '-',
      'Jenis Kelamin'            => $p['pemohon']['jenis_kelamin'] ?? '-',
      'Pekerjaan'                => $p['pemohon']['pekerjaan'] ?? '-',
      'Kewarganegaraan'          => $warga,
      'A g a m a'                => $p['pemohon']['agama'] ?? '-',
      'Status Perkawinan'        => $p['pemohon']['status_kawin'] ?? '-',
      'A l a m a t'              => $p['pemohon']['alamat_lengkap'] ?? '-',
      'No. NIK'                  => $p['pemohon']['nik'] ?? '-',
      'No. KK'                   => $p['pemohon']['no_kk'] ?? '-',
  ];
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $p['nomor_surat'] . ' - ' . ($p['pemohon']['nama'] ?? '') }}</title>
<style>
  @page { size: A4; margin: 15mm 20mm; }
  * { box-sizing: border-box; }
  body { margin: 0; background: #e2e8f0; font-family: "Times New Roman", Times, serif; font-size: 12pt; color: #000; line-height: 1.5; }
  .alat { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 12px; background: #0b1a3d; font-family: Arial, sans-serif; }
  .alat button, .alat a { border: 0; border-radius: 999px; padding: 9px 20px; font-size: 14px; font-weight: 700; cursor: pointer; text-decoration: none; }
  .alat button { background: #fff; color: #1e40af; }
  .alat a { background: transparent; color: #bfdbfe; }
  .kertas { width: 210mm; min-height: 297mm; margin: 20px auto; padding: 15mm 20mm; background: #fff; box-shadow: 0 10px 40px rgba(0,0,0,.15); }
  .kop { display: flex; align-items: center; gap: 14px; padding-bottom: 4px; border-bottom: 4px double #000; }
  .kop img { width: 78px; height: auto; }
  .kop .teks { flex: 1; text-align: center; line-height: 1.2; }
  .kop .b1, .kop .b2 { font-size: 14pt; font-weight: bold; }
  .kop .b3 { font-size: 16pt; font-weight: bold; letter-spacing: .5px; }
  .kop .b4 { font-size: 9.5pt; white-space: nowrap; }
  .kop .b5 { font-size: 10pt; font-style: italic; }
  .judul { margin-top: 16px; text-align: center; }
  .judul h1 { margin: 0; font-size: 13pt; text-decoration: underline; letter-spacing: .5px; }
  .judul p { margin: 0; }
  .paragraf { margin: 8px 0; text-align: justify; text-indent: 40px; }
  table.data { margin: 6px 0 6px 40px; border-collapse: collapse; }
  table.data td { padding: 1px 6px 1px 0; vertical-align: top; }
  table.data td:first-child { width: 190px; }
  table.data td:nth-child(2) { width: 14px; }
  table.tabel-waris { width: 100%; margin: 8px 0; border-collapse: collapse; font-size: 11pt; }
  table.tabel-waris th, table.tabel-waris td { border: 1px solid #000; padding: 3px 6px; text-align: left; vertical-align: top; }
  table.tabel-waris th { background: #f1f5f9; }
  .baris-ttd { display: flex; justify-content: space-between; gap: 24px; margin-top: 22px; page-break-inside: avoid; }
  .ttd { width: 300px; text-align: center; }
  .ttd .ruang { height: 78px; }
  .ttd .nama { font-weight: bold; text-decoration: underline; }
  .materai { display: inline-block; margin: 8px 0; padding: 14px 10px; border: 1px dashed #64748b; color: #64748b; font-size: 9pt; }
  .tengah { text-align: center; margin-top: 18px; }
  @media print {
    body { background: #fff; }
    .alat { display: none; }
    .kertas { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
    .materai { border-color: #cbd5e1; }
  }
</style>
</head>
<body>
<div class="alat">
  <button type="button" id="tombol-cetak">🖨 Cetak</button>
  <a href="{{ url('pegawai/periksa?id=' . $p['id']) }}">&larr; Kembali</a>
</div>

<div class="kertas">
  <!-- KOP -->
  <div class="kop">
    @if ($adaLogo)<img src="{{ asset('assets/img/logo-kop.png') }}" alt="Logo">@endif
    <div class="teks">
      <div class="b1">{{ kel('kop_baris_1') }}</div>
      <div class="b2">{{ kel('kop_baris_2') }}</div>
      <div class="b3">{{ mb_strtoupper(kel('nama')) }}</div>
      <div class="b4">{{ kel('kop_alamat') }}{{ kel('telepon') ? ' Telp. ' . kel('telepon') : '' }}{{ kel('fax') ? ' Fax. ' . kel('fax') : '' }} {{ kel('kop_kota') }}</div>
      @if (kel('email'))<div class="b5">Email : {{ kel('email') }}</div>@endif
    </div>
    @if ($adaLogo)<div style="width:78px"></div>@endif
  </div>

  <!-- JUDUL -->
  <div class="judul">
    <h1>{{ $judulSurat }}</h1>
    <p>Nomor : {{ $p['nomor_surat'] }}</p>
  </div>

  <!-- PEMBUKA -->
  @if ($pernyataan)
    <p class="paragraf">Yang bertanda tangan di bawah ini :</p>
  @else
    <p class="paragraf">Yang bertanda tangan di bawah ini kami {{ $lurah['jabatan'] . ' ' . $namaPendek }} {{ str_replace(',', '', kel('wilayah')) }}, menerangkan dengan sebenarnya bahwa :</p>
  @endif

  <table class="data">
    @foreach ($data as $label => $nilai)
      <tr><td>{{ $label }}</td><td>:</td><td>@if ($loop->first)<b>{{ $nilai }}</b>@else{{ $nilai ?: '-' }}@endif</td></tr>
    @endforeach
  </table>

  <!-- ISI (dari template layanan) -->
  {!! isi_surat($p) !!}

  @if ($pernyataan)
    <p class="paragraf">Demikian surat pernyataan ini {{ $kami ? 'kami' : 'saya' }} buat dengan sebenarnya dalam keadaan sehat jasmani dan rohani tanpa paksaan dari pihak mana pun. Apabila di kemudian hari pernyataan ini tidak benar, {{ $kami ? 'kami' : 'saya' }} bersedia menanggung segala akibatnya sesuai ketentuan hukum yang berlaku.</p>
  @else
    <p class="paragraf">Demikian {{ $sebutan }} ini kami buat dengan sebenarnya dan dapat dipergunakan sebagaimana mestinya.</p>
  @endif

  <!-- TANDA TANGAN -->
  @php
    // Blok pejabat "Mengetahui" (Camat, Danramil, ...) + Lurah. Nama pejabat luar diisi tangan.
    $blokMengetahui = array_map(fn ($j) => ['jabatan' => $j, 'nama' => null, 'nip' => null], $mengetahui);
    $blokLurah = ['jabatan' => $jabatanLurah, 'nama' => $lurah['nama'], 'nip' => $lurah['nip']];
  @endphp

  @if ($pernyataan)
    <div class="baris-ttd">
      <div class="ttd">
        @if ($saksi)
          <div>Saksi – saksi :</div>
          @foreach ($saksi as $n => $s)
            <div style="text-align:left;margin-top:18px">{{ $n + 1 }}. {{ $s }} &nbsp; ( ........................ )</div>
          @endforeach
        @endif
      </div>
      <div class="ttd">
        <div>{{ $tanggal }}</div>
        <div>Yang membuat pernyataan,</div>
        @if ($kami)<div style="font-size:10pt">(mewakili para ahli waris)</div>@endif
        <div class="materai">Materai<br>Rp 10.000</div>
        <div class="nama">{{ mb_strtoupper($p['pemohon']['nama'] ?? '') }}</div>
      </div>
    </div>
    <div class="tengah">Mengetahui,</div>
    @include('pegawai.partials.ttd-baris', ['blok' => array_merge($blokMengetahui, [$blokLurah])])

  @elseif ($rekomendasi)
    <div class="baris-ttd">
      <div class="ttd">
        <div>&nbsp;</div>
        <div><b>Pemohon,</b></div>
        <div class="ruang"></div>
        <div class="nama">{{ mb_strtoupper($p['pemohon']['nama'] ?? '') }}</div>
      </div>
      <div class="ttd">
        <div>{{ $tanggal }}</div>
        <div><b>{{ $jabatanLurah }}</b></div>
        <div class="ruang"></div>
        <div class="nama">{{ $lurah['nama'] }}</div>
        @if ($lurah['nip'])<div>{{ $lurah['nip'] }}</div>@endif
      </div>
    </div>
    @if ($blokMengetahui)
      <div class="tengah">Mengetahui,</div>
      @include('pegawai.partials.ttd-baris', ['blok' => $blokMengetahui])
    @endif

  @elseif (count($blokMengetahui) === 1)
    <div class="baris-ttd">
      <div class="ttd">
        <div>&nbsp;</div>
        <div>Mengetahui,</div>
        <div><b>{{ $blokMengetahui[0]['jabatan'] }}</b></div>
        <div class="ruang"></div>
        <div>( ........................................ )</div>
        <div>NIP. ........................................</div>
      </div>
      <div class="ttd">
        <div>{{ $tanggal }}</div>
        <div>&nbsp;</div>
        <div><b>{{ $jabatanLurah }}</b></div>
        <div class="ruang"></div>
        <div class="nama">{{ $lurah['nama'] }}</div>
        @if ($lurah['nip'])<div>{{ $lurah['nip'] }}</div>@endif
      </div>
    </div>

  @else
    <div class="baris-ttd">
      <div class="ttd"></div>
      <div class="ttd">
        <div>{{ $tanggal }}</div>
        <div><b>{{ $jabatanLurah }}</b></div>
        <div class="ruang"></div>
        <div class="nama">{{ $lurah['nama'] }}</div>
        @if ($lurah['nip'])<div>{{ $lurah['nip'] }}</div>@endif
      </div>
    </div>
    @if ($blokMengetahui)
      <div class="tengah">Mengetahui,</div>
      @include('pegawai.partials.ttd-baris', ['blok' => $blokMengetahui])
    @endif
  @endif
</div>
<script nonce="{{ csp_nonce() }}">document.getElementById('tombol-cetak').addEventListener('click', () => window.print());</script>
</body>
</html>
