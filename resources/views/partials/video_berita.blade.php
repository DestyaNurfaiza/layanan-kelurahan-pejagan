@php
  $videoEmbed = embed_video_berita($item['video_url'] ?? null);
  $videoLokal = $item['video_file'] ?? null;
  $videoLokalAda = video_berita_ada($videoLokal);
@endphp
@if ($videoLokalAda)
  <video controls preload="metadata" playsinline class="mt-5 aspect-video w-full rounded-xl bg-slate-900" src="{{ asset($videoLokal) }}">Browser tidak mendukung video.</video>
@elseif ($videoEmbed)
  <div class="mt-5 aspect-video overflow-hidden rounded-xl bg-slate-900">
    <iframe src="{{ $videoEmbed }}" title="Video: {{ $item['judul'] }}" loading="lazy" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" class="h-full w-full border-0"></iframe>
  </div>
@endif
