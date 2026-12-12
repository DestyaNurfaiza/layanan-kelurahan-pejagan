{{-- Prioritas thumbnail: foto asli -> frame MP4 -> thumbnail YouTube -> fallback ilustrasi.
     Untuk Vimeo tanpa foto, tampilkan placeholder video (tidak mengambil gambar dari situs tak tepercaya). --}}
@php
  $fotoThumbnail = gambar_publik_ada($b['gambar'] ?? null);
  $videoLokal = $b['video_file'] ?? null;
  $adaVideoLokal = video_berita_ada($videoLokal);
  $videoEmbed = embed_video_berita($b['video_url'] ?? null);
  $youtubeThumbnail = thumbnail_youtube_berita($b['video_url'] ?? null);
  $adaVideo = $adaVideoLokal || $videoEmbed;
@endphp
@if ($fotoThumbnail)
  <img src="{{ asset($b['gambar']) }}" alt="Foto {{ $b['judul'] }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
@elseif ($adaVideoLokal)
  <video class="pointer-events-none h-full w-full object-cover" preload="metadata" muted playsinline aria-hidden="true" tabindex="-1" src="{{ asset($videoLokal) }}#t=0.1"></video>
@elseif ($youtubeThumbnail)
  <img src="{{ $youtubeThumbnail }}" alt="Thumbnail video {{ $b['judul'] }}" loading="lazy" referrerpolicy="no-referrer" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
@else
  <div class="grid h-full w-full place-items-center bg-gradient-to-br {{ $w['latar'] }} transition duration-500 group-hover:scale-105">
    <svg class="h-14 w-14 text-white/80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $w['ikon'] }}"/></svg>
  </div>
@endif
@if ($adaVideo)
  <span class="absolute bottom-4 right-4 rounded-full bg-black/65 px-3 py-1 text-xs font-semibold text-white">▶ Video</span>
@endif
