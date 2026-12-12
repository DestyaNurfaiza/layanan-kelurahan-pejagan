{{-- Halaman galat sederhana (tanpa detail teknis). --}}
@include('partials.head', ['judul' => $judulGalat])
<body class="grid min-h-screen place-items-center bg-gradient-to-br from-biru-100 via-white to-indigo-100 px-6 font-sans text-slate-800 antialiased">
  <div class="w-full max-w-md rounded-2xl border border-white/80 bg-white/80 p-8 text-center shadow-[0_30px_70px_-30px_rgba(30,58,138,.45)]">
    <p class="text-5xl font-extrabold text-biru-600">{{ $kode }}</p>
    <h1 class="mt-3 text-xl font-bold text-biru-950">{{ $judulGalat }}</h1>
    <p class="mt-2 text-sm text-slate-600">{{ $pesanGalat }}</p>
    <a href="{{ url('/') }}" class="mt-6 inline-block rounded-xl bg-biru-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-biru-700">Kembali ke beranda</a>
  </div>
</body>
</html>
