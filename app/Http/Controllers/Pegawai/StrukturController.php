<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Services\StrukturOrganisasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * STRUKTUR ORGANISASI (pegawai/struktur) — khusus admin:
 * kelola individu perangkat kelurahan, foto, jabatan utama, dan jabatan rangkap.
 */
class StrukturController extends Controller
{
    public function __construct(
        protected StrukturOrganisasiService $strukturService
    ) {}

    public function index(Request $request)
    {
        $id = (int) $request->query('id', 0);
        $cari = mb_substr(trim(is_string($request->query('cari')) ? $request->query('cari') : ''), 0, 100);
        $filterUnit = is_string($request->query('unit')) && isset(UNIT_KERJA_PEJABAT[$request->query('unit')]) ? $request->query('unit') : '';
        $filterStatus = is_string($request->query('status')) && in_array($request->query('status'), STATUS_KEPEGAWAIAN, true) ? $request->query('status') : '';

        $ubah = null;
        if ($id > 0) {
            $ubah = baris(DB::table('pejabat')->where('id', $id));
            if (!$ubah) {
                flash('error', 'Data pegawai tidak ditemukan.');
                return redirect(url('pegawai/struktur'));
            }
            $ubah['penugasan'] = semua(
                DB::table('pejabat_jabatan')
                    ->where('pejabat_id', $id)
                    ->orderByDesc('is_utama')
                    ->orderBy('tingkat')
                    ->orderBy('urutan')
            );
            $utama = current(array_filter($ubah['penugasan'], fn ($j) => (bool) $j['is_utama'])) ?: null;
            $ubah['is_plt'] = $utama ? (bool) $utama['is_plt'] : str_starts_with(strtolower($ubah['jabatan']), 'plt');
        }

        $daftar = $this->strukturService->semuaIndividu(false, $cari, $filterUnit, $filterStatus);
        $statistik = $this->strukturService->statistik();

        $form = $ubah ?? [
            'tingkat'            => 4,
            'jabatan'            => '',
            'nama'               => '',
            'nip'                => '',
            'pangkat'            => '',
            'golongan'           => '',
            'status_kepegawaian' => 'PNS',
            'unit_kerja'         => 'sekretariat',
            'foto'               => null,
            'urutan'             => count($daftar) + 1,
            'aktif'              => 1,
            'is_plt'             => false,
        ];

        return view('pegawai.struktur', [
            'u'            => pengguna(),
            'judul'        => 'Struktur organisasi',
            'aktif'        => 'struktur',
            'id'           => $id,
            'ubah'         => $ubah,
            'daftar'       => $daftar,
            'statistik'    => $statistik,
            'cari'         => $cari,
            'filterUnit'   => $filterUnit,
            'filterStatus' => $filterStatus,
            'form'         => $form,
        ]);
    }

    public function simpan(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $ubah = $id > 0 ? baris(DB::table('pejabat')->where('id', $id)) : null;
        $aksi = $request->input('aksi', 'simpan');
        $kini = sekarang();

        if ($id > 0 && !$ubah) {
            flash('error', 'Data pegawai tidak ditemukan.');
            return redirect(url('pegawai/struktur'));
        }

        // Nonaktifkan, bukan hapus fisik: relasi dan riwayat pejabat tetap terjaga.
        if ($aksi === 'hapus' && $ubah) {
            DB::transaction(function () use ($id, $kini) {
                DB::table('pejabat')->where('id', $id)->update(['aktif' => 0, 'updated_at' => $kini]);
                DB::table('pejabat_jabatan')->where('pejabat_id', $id)->update(['aktif' => 0, 'updated_at' => $kini]);
            });
            flash('success', 'Pegawai telah dinonaktifkan. Data dan foto tetap tersimpan.');
            return redirect(url('pegawai/struktur'));
        }

        // Form jabatan tambahan diproses secara independen dari form identitas pegawai.
        // Tidak boleh memperbarui identitas utama jika hanya mengedit jabatan rangkap.
        if (in_array($aksi, ['tambah_jabatan', 'ubah_jabatan', 'hapus_jabatan', 'aktifkan_jabatan'], true)) {
            if (!$ubah) {
                flash('error', 'Pilih pegawai terlebih dahulu.');
                return redirect(url('pegawai/struktur'));
            }
            $jabatanId = (int) $request->input('jabatan_id', 0);
            $target = $jabatanId > 0
                ? DB::table('pejabat_jabatan')->where('id', $jabatanId)->where('pejabat_id', $id)->where('is_utama', 0)->first()
                : null;
            if ($aksi !== 'tambah_jabatan' && !$target) {
                flash('error', 'Jabatan tambahan tidak ditemukan pada pegawai ini.');
                return redirect(url('pegawai/struktur?id=' . $id . '#jabatan-tambahan'));
            }
            if ($aksi === 'hapus_jabatan' || $aksi === 'aktifkan_jabatan') {
                DB::table('pejabat_jabatan')->where('id', $jabatanId)->where('pejabat_id', $id)
                    ->where('is_utama', 0)->update(['aktif' => $aksi === 'aktifkan_jabatan' ? 1 : 0, 'updated_at' => $kini]);
                flash('success', $aksi === 'aktifkan_jabatan' ? 'Jabatan tambahan diaktifkan kembali.' : 'Jabatan tambahan dinonaktifkan tanpa menghapus riwayat.');
                return redirect(url('pegawai/struktur?id=' . $id . '#jabatan-tambahan'));
            }

            $input = $request->validate([
                'jabatan_rangkap' => ['required', 'string', 'max:100'],
                'unit_rangkap' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(UNIT_KERJA_PEJABAT))],
                'tingkat_rangkap' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(TINGKAT_PEJABAT))],
                'urutan_rangkap' => ['nullable', 'integer', 'between:-100000,100000'],
            ]);
            $namaJabatan = trim($input['jabatan_rangkap']);
            if ($namaJabatan === '') {
                return back()->withErrors(['jabatan_rangkap' => 'Jabatan tidak boleh kosong.'])->withInput();
            }
            // Cegah jabatan identik milik individu yang sama, termasuk jabatan utamanya.
            $duplikat = DB::table('pejabat_jabatan')->where('pejabat_id', $id)
                ->whereRaw('LOWER(jabatan) = ?', [mb_strtolower($namaJabatan)])
                ->where('unit_kerja', $input['unit_rangkap']);
            if ($target) $duplikat->where('id', '<>', $jabatanId);
            if ($duplikat->exists()) {
                return back()->withErrors(['jabatan_rangkap' => 'Jabatan yang sama pada unit ini sudah dimiliki pegawai.'])->withInput();
            }
            $dataJabatan = [
                'jabatan' => $namaJabatan,
                'unit_kerja' => $input['unit_rangkap'],
                'tingkat' => (int) $input['tingkat_rangkap'],
                'is_plt' => $request->boolean('is_plt_rangkap') ? 1 : 0,
                'urutan' => (int) ($input['urutan_rangkap'] ?? 1),
                'perlu_konfirmasi' => 0,
                'updated_at' => $kini,
            ];
            if ($target) {
                DB::table('pejabat_jabatan')->where('id', $jabatanId)->where('pejabat_id', $id)
                    ->where('is_utama', 0)->update($dataJabatan);
            } else {
                DB::table('pejabat_jabatan')->insert($dataJabatan + [
                    'pejabat_id' => $id, 'is_utama' => 0, 'aktif' => 1, 'created_at' => $kini,
                ]);
            }
            flash('success', $target ? 'Jabatan tambahan berhasil diperbarui.' : 'Jabatan tambahan berhasil ditambahkan.');
            return redirect(url('pegawai/struktur?id=' . $id . '#jabatan-tambahan'));
        }

        if (!in_array($aksi, ['simpan', ''], true)) {
            flash('error', 'Aksi struktur organisasi tidak dikenali.');
            return redirect(url('pegawai/struktur'));
        }

        // Validasi dilakukan sebelum unggahan dan perubahan database.
        $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:100'],
            'nip' => ['nullable', 'string', 'max:40'],
            'pangkat' => ['nullable', 'string', 'max:60'],
            'golongan' => ['nullable', 'string', 'max:20'],
            'status_kepegawaian' => ['required', \Illuminate\Validation\Rule::in(STATUS_KEPEGAWAIAN)],
            'unit_kerja' => ['required', \Illuminate\Validation\Rule::in(array_keys(UNIT_KERJA_PEJABAT))],
            'tingkat' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(TINGKAT_PEJABAT))],
            'urutan' => ['nullable', 'integer', 'between:-100000,100000'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $s = fn (string $k) => is_string($request->input($k)) ? $request->input($k) : '';
        $tingkat = isset(TINGKAT_PEJABAT[(int) $request->input('tingkat', 4)]) ? (int) $request->input('tingkat') : 4;
        $unitKerja = isset(UNIT_KERJA_PEJABAT[$s('unit_kerja')]) ? $s('unit_kerja') : 'sekretariat';
        $statusKepegawaian = in_array($s('status_kepegawaian'), STATUS_KEPEGAWAIAN, true) ? $s('status_kepegawaian') : 'PNS';
        $isPlt = $request->filled('is_plt') ? 1 : 0;

        $d = [
            'tingkat'            => $tingkat,
            'jabatan'            => mb_substr(trim($s('jabatan')), 0, 100),
            'nama'               => mb_substr(trim($s('nama')), 0, 100),
            'nip'                => mb_substr(trim($s('nip')), 0, 40),
            'pangkat'            => mb_substr(trim($s('pangkat')), 0, 60) ?: null,
            'golongan'           => mb_substr(trim($s('golongan')), 0, 20) ?: null,
            'status_kepegawaian' => $statusKepegawaian,
            'unit_kerja'         => $unitKerja,
            'urutan'             => max(-100000, min(100000, (int) $request->input('urutan', 0))),
            'aktif'              => $request->filled('aktif') ? 1 : 0,
        ];

        $galat = ($d['jabatan'] === '' || $d['nama'] === '') ? 'Jabatan dan nama wajib diisi.' : null;
        $fotoLama = $ubah['foto'] ?? null;
        $fotoBaru = $fotoLama;
        $fileBaruTerunggah = null;

        // Upload file baru terlebih dahulu sebelum menyentuh foto lama
        $f = $request->file('foto');
        if (!$galat && $f && !is_array($f)) {
            try {
                $fileBaruTerunggah = simpan_gambar_publik($f, 'struktur');
                $fotoBaru = $fileBaruTerunggah;
            } catch (RuntimeException $ex) {
                $galat = $ex->getMessage();
            }
        } elseif (!$galat && $request->boolean('hapus_foto')) {
            $fotoBaru = null;
        }

        if ($galat) {
            if ($fileBaruTerunggah) {
                hapus_gambar_publik($fileBaruTerunggah);
            }
            flash('error', $galat);
            return redirect(url('pegawai/struktur' . ($ubah ? '?id=' . $id : '')))->withInput();
        }

        if ($ubah && $fileBaruTerunggah && !empty($ubah['catatan_verifikasi']) && str_contains(strtolower($ubah['catatan_verifikasi']), 'foto')) {
            $d['catatan_verifikasi'] = null;
        }

        try {
            DB::transaction(function () use ($ubah, $id, $d, $fotoBaru, $isPlt, $kini) {
                if ($ubah) {
                    DB::table('pejabat')->where('id', $id)->update($d + ['foto' => $fotoBaru, 'updated_at' => $kini]);
                    $utama = DB::table('pejabat_jabatan')->where('pejabat_id', $id)->where('is_utama', 1)->first();
                    if ($utama) {
                        DB::table('pejabat_jabatan')->where('id', $utama->id)->update([
                            'jabatan'    => $d['jabatan'],
                            'unit_kerja' => $d['unit_kerja'],
                            'tingkat'    => $d['tingkat'],
                            'is_plt'     => $isPlt,
                            'urutan'     => $d['urutan'],
                            'aktif'      => $d['aktif'],
                            'updated_at' => $kini,
                        ]);
                    } else {
                        DB::table('pejabat_jabatan')->insert([
                            'pejabat_id'       => $id,
                            'jabatan'          => $d['jabatan'],
                            'unit_kerja'       => $d['unit_kerja'],
                            'tingkat'          => $d['tingkat'],
                            'is_utama'         => 1,
                            'is_plt'           => $isPlt,
                            'perlu_konfirmasi' => 0,
                            'urutan'           => $d['urutan'],
                            'aktif'            => $d['aktif'],
                            'created_at'       => $kini,
                            'updated_at'       => $kini,
                        ]);
                    }
                } else {
                    $newId = (int) DB::table('pejabat')->insertGetId($d + ['foto' => $fotoBaru, 'created_at' => $kini, 'updated_at' => $kini]);
                    DB::table('pejabat_jabatan')->insert([
                        'pejabat_id'       => $newId,
                        'jabatan'          => $d['jabatan'],
                        'unit_kerja'       => $d['unit_kerja'],
                        'tingkat'          => $d['tingkat'],
                        'is_utama'         => 1,
                        'is_plt'           => $isPlt,
                        'perlu_konfirmasi' => 0,
                        'urutan'           => $d['urutan'],
                        'aktif'            => $d['aktif'],
                        'created_at'       => $kini,
                        'updated_at'       => $kini,
                    ]);
                }
            });
        } catch (Throwable $ex) {
            if ($fileBaruTerunggah) {
                hapus_gambar_publik($fileBaruTerunggah);
            }
            throw $ex;
        }

        // Hapus foto lama hanya setelah transaksi sukses dan tidak dipakai record lain
        if ($fotoLama && $fotoLama !== $fotoBaru) {
            $this->hapusFotoJikaTidakDipakai($fotoLama);
        }

        flash('success', $ubah ? 'Perubahan data pegawai berhasil disimpan.' : 'Pegawai baru berhasil ditambahkan ke struktur.');
        return redirect(url('pegawai/struktur' . ($ubah ? '?id=' . $id : '')));
    }

    private function hapusFotoJikaTidakDipakai(?string $path): void
    {
        if (!$path) return;
        if (!DB::table('pejabat')->where('foto', $path)->exists()) {
            hapus_gambar_publik($path);
        }
    }
}
