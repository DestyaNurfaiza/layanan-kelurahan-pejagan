<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * NOTIFIKASI (warga & pegawai) — pengganti notifikasi.php
 * - /notifikasi?json=1   : data untuk lonceng (dipanggil otomatis oleh JavaScript tiap 20 detik)
 * - /notifikasi?buka=ID  : tandai dibaca lalu buka halaman terkait
 * - /notifikasi          : semua notifikasi
 * - POST aksi=baca_semua : tandai semua dibaca
 */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        // Permintaan dari lonceng: jawab JSON, jangan dialihkan ke halaman login
        if ($request->has('json')) {
            $u = pengguna();
            if (!$u) {
                return response()->json(['masuk' => false], 401)->header('Cache-Control', 'no-store');
            }
            $daftar = DB::table('notifikasi')->where('user_id', $u['id'])->orderByDesc('id')->limit(8)
                ->get(['id', 'judul', 'pesan', 'jenis', 'dibaca_at', 'created_at'])
                ->map(fn ($n) => [
                    'id'     => (int) $n->id,
                    'judul'  => $n->judul,
                    'pesan'  => $n->pesan,
                    'jenis'  => $n->jenis,
                    'dibaca' => $n->dibaca_at !== null,
                    'waktu'  => waktu_lalu($n->created_at),
                    'tautan' => url('notifikasi?buka=' . $n->id),
                ])->all();
            return response()
                ->json(['masuk' => true, 'belum' => jumlah_notifikasi_baru($u['id']), 'daftar' => $daftar], 200, [], JSON_UNESCAPED_UNICODE)
                ->header('Cache-Control', 'no-store');
        }

        $u = pengguna();
        if (!$u) {
            if ($request->isMethod('GET')) session(['setelah_login' => $request->fullUrl()]);
            flash('info', 'Silakan masuk terlebih dahulu.');
            return redirect(url('login'));
        }

        // Buka satu notifikasi (hanya milik sendiri)
        if ($request->has('buka')) {
            $n = DB::table('notifikasi')->where('id', (int) $request->query('buka'))->where('user_id', $u['id'])->first();
            if ($n) {
                if (!$n->dibaca_at) DB::table('notifikasi')->where('id', $n->id)->update(['dibaca_at' => sekarang()]);
                if ($tautan = tautan_notifikasi_aman($n->tautan)) return redirect(url($tautan));
            }
            return redirect(url('notifikasi'));
        }

        $daftar = semua(DB::table('notifikasi')->where('user_id', $u['id'])->orderByDesc('id')->limit(100));

        return view('notifikasi', [
            'u' => $u, 'judul' => 'Notifikasi', 'aktif' => 'notif', 'daftar' => $daftar,
            'warnaJenis' => [
                'info'       => 'bg-biru-100 text-biru-700',
                'sukses'     => 'bg-emerald-100 text-emerald-700',
                'peringatan' => 'bg-orange-100 text-orange-700',
                'bahaya'     => 'bg-red-100 text-red-700',
            ],
        ]);
    }

    public function aksi(Request $request)
    {
        $u = pengguna();
        if ($request->input('aksi') === 'baca_semua') {
            DB::table('notifikasi')->where('user_id', $u['id'])->whereNull('dibaca_at')->update(['dibaca_at' => sekarang()]);
        }
        if ($request->filled('ajax')) return response()->json(['ok' => true]);
        return redirect(url('notifikasi'));
    }
}
