@extends('layouts.dash')
@section('isi')
<div class="mx-auto max-w-3xl">
  <div class="flex items-center justify-between gap-3">
    <h1 class="text-2xl font-extrabold text-biru-950">Notifikasi</h1>
    @if (array_filter($daftar, fn ($n) => !$n['dibaca_at']))
      <form method="post" action="{{ url('notifikasi') }}">@csrf<input type="hidden" name="aksi" value="baca_semua"><button class="text-sm font-semibold text-biru-700 hover:underline">Tandai semua dibaca</button></form>
    @endif
  </div>

  <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    @foreach ($daftar as $n)
      <a href="{{ url('notifikasi?buka=' . $n['id']) }}" class="flex gap-4 border-b border-slate-100 p-4 last:border-0 hover:bg-biru-50/50 {{ $n['dibaca_at'] ? '' : 'bg-biru-50/40' }}">
        <span class="mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $warnaJenis[$n['jenis']] ?? $warnaJenis['info'] }}">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1"/></svg>
        </span>
        <span class="min-w-0 flex-1">
          <span class="flex items-center gap-2"><span class="font-semibold text-slate-800">{{ $n['judul'] }}</span>@if (!$n['dibaca_at'])<span class="h-2 w-2 rounded-full bg-biru-600"></span>@endif</span>
          <span class="mt-0.5 block text-sm text-slate-600">{{ $n['pesan'] }}</span>
          <span class="mt-1 block text-xs text-slate-400">{{ waktu_lalu($n['created_at']) }}</span>
        </span>
      </a>
    @endforeach
    @if (!$daftar)<p class="p-10 text-center text-sm text-slate-500">Belum ada notifikasi.</p>@endif
  </div>
</div>
@endsection
