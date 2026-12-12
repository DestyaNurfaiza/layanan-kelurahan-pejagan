{{-- Bagian <head>. Variabel: $judul (opsional), $cssTambahan (opsional) --}}
@php $judulLengkap = isset($judul) && $judul !== null ? $judul . ' · ' . kel('nama') : config('app.name') . ' · ' . kel('nama'); @endphp
<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $judulLengkap }}</title>
  <meta name="description" content="Ajukan surat keterangan {{ kel('nama') }} secara online, tanpa antre.">
  <meta name="theme-color" content="#1e3a8a">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
@if (kel('tailwind_cdn'))
  <!-- Tailwind CDN (mode lama). Disarankan memakai file lokal: TAILWIND_CDN=false di .env -->
  <script src="https://cdn.tailwindcss.com/3.4.16" nonce="{{ csp_nonce() }}"></script>
  <script nonce="{{ csp_nonce() }}">
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans:    ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            display: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
          },
          colors: {
            // Biru utama
            biru:   { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a',950:'#0b1a3d' },
            // Biru langit untuk aksen di atas latar gelap
            langit: { 200:'#e0f2fe',300:'#bae6fd',400:'#7dd3fc',500:'#38bdf8',600:'#0ea5e9' },
            // Putih kebiruan / abu netral untuk latar dan garis
            kabut:  { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b' },
          },
          boxShadow: { lembut: '0 12px 32px -14px rgba(37,99,235,.45)' },
        }
      }
    }
  </script>
@else
  <!-- Tailwind CSS hasil build (tailwind.config.js), disimpan lokal -->
  <link rel="stylesheet" href="{{ asset('assets/css/tailwind.css') }}?v={{ @filemtime(public_path('assets/css/tailwind.css')) }}">
@endif
  <style>
    [x-cloak]{display:none}
    body{font-family:Inter,ui-sans-serif,system-ui,sans-serif;font-feature-settings:'cv11','ss01'}
    h1,h2,h3{letter-spacing:-.025em}
    /* Gradasi khas: biru - putih - biru */
    .gradasi-bpb{background-image:linear-gradient(90deg,#1e3a8a 0%,#3b82f6 30%,#ffffff 50%,#3b82f6 70%,#1e3a8a 100%)}
  </style>
  @if (!empty($cssTambahan))<link rel="stylesheet" href="{{ asset($cssTambahan) }}?v={{ @filemtime(public_path($cssTambahan)) }}">@endif
</head>
