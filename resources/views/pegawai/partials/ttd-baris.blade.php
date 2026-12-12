{{-- Deretan kolom tanda tangan pejabat (2 per baris). $blok = [['jabatan','nama','nip'], ...] --}}
@foreach (array_chunk($blok, 2) as $baris)
  <div class="baris-ttd" style="margin-top:4px;{{ count($baris) === 1 ? 'justify-content:center' : '' }}">
    @foreach ($baris as $b)
      <div class="ttd">
        <div style="white-space:nowrap"><b>{{ $b['jabatan'] }}</b></div>
        <div class="ruang"></div>
        @if ($b['nama'])
          <div class="nama">{{ $b['nama'] }}</div>
          @if ($b['nip'])<div>{{ $b['nip'] }}</div>@endif
        @else
          <div>( ........................................ )</div>
          <div>NIP. ........................................</div>
        @endif
      </div>
    @endforeach
  </div>
@endforeach
