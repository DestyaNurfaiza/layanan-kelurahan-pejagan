<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StrukturOrganisasiService
{
    /**
     * Ambil seluruh individu aktif beserta penugasan jabatannya.
     *
     * @return array<int, array>
     */
    public function semuaIndividu(bool $hanyaAktif = true, ?string $cari = null, ?string $unit = null, ?string $status = null): array
    {
        $q = DB::table('pejabat')->orderBy('tingkat')->orderBy('urutan')->orderBy('id');
        if ($hanyaAktif) {
            $q->where('aktif', 1);
        }
        if ($cari !== null && $cari !== '') {
            $pola = like_aman($cari);
            $q->where(fn ($w) => $w->where('nama', 'like', $pola)->orWhere('jabatan', 'like', $pola)->orWhere('nip', 'like', $pola));
        }
        if ($unit !== null && $unit !== '') {
            $q->where('unit_kerja', $unit);
        }
        if ($status !== null && $status !== '') {
            $q->where('status_kepegawaian', $status);
        }

        $individu = semua($q);
        if ($individu === []) {
            return [];
        }

        $ids = array_column($individu, 'id');
        $penugasanQ = DB::table('pejabat_jabatan')
            ->whereIn('pejabat_id', $ids)
            ->orderByDesc('is_utama')
            ->orderBy('tingkat')
            ->orderBy('urutan')
            ->orderBy('id');
        if ($hanyaAktif) {
            $penugasanQ->where('aktif', 1);
        }

        $mapPenugasan = [];
        foreach (semua($penugasanQ) as $pj) {
            $mapPenugasan[(int) $pj['pejabat_id']][] = $pj;
        }

        foreach ($individu as &$p) {
            $list = $mapPenugasan[(int) $p['id']] ?? [];
            $p['penugasan'] = $list;
            $p['jabatan_rangkap'] = array_values(array_filter($list, fn ($j) => !(bool) $j['is_utama']));
        }

        return $individu;
    }

    /**
     * Hitung statistik berdasarkan individu unik aktif & penugasan jabatan aktif.
     */
    public function statistik(): array
    {
        $individu = $this->semuaIndividu(true);
        $pns = 0;
        $pppk = 0;
        $totalPenugasan = 0;
        $jumlahRangkap = 0;

        foreach ($individu as $p) {
            if (($p['status_kepegawaian'] ?? 'PNS') === 'PPPK PW') {
                $pppk++;
            } else {
                $pns++;
            }
            $cnt = count($p['penugasan']);
            if ($cnt === 0) $cnt = 1;
            $totalPenugasan += $cnt;
            if ($cnt > 1) {
                $jumlahRangkap++;
            }
        }

        return [
            'total_individu'  => count($individu),
            'pns'             => $pns,
            'pppk_pw'         => $pppk,
            'total_penugasan' => $totalPenugasan,
            'jabatan_rangkap' => $jumlahRangkap,
        ];
    }

    /**
     * Bangun struktur hierarki (Tingkat 1..3) + daftar perangkat per unit kerja.
     */
    public function dataPublik(): array
    {
        $individu = $this->semuaIndividu(true);
        $byId = array_column($individu, null, 'id');

        $penugasan = semua(
            DB::table('pejabat_jabatan')
                ->where('aktif', 1)
                ->orderBy('tingkat')
                ->orderBy('urutan')
                ->orderBy('id')
        );

        $pimpinan = null;
        $sekretaris = null;
        $seksi = [];

        foreach ($penugasan as $pj) {
            $ind = $byId[(int) $pj['pejabat_id']] ?? null;
            if (!$ind) continue;
            $kartu = [
                'id'                 => $ind['id'],
                'nama'               => $ind['nama'],
                'nip'                => $ind['nip'],
                'pangkat'            => $ind['pangkat'] ?? null,
                'golongan'           => $ind['golongan'] ?? null,
                'foto'               => $ind['foto'],
                'jabatan'            => $pj['jabatan'],
                'unit_kerja'         => $pj['unit_kerja'],
                'tingkat'            => (int) $pj['tingkat'],
                'is_plt'             => (bool) $pj['is_plt'],
                'status_kepegawaian' => $ind['status_kepegawaian'] ?? 'PNS',
            ];

            if ((int) $pj['tingkat'] === 1 && !$pimpinan) {
                $pimpinan = $kartu;
            } elseif ((int) $pj['tingkat'] === 2 && !$sekretaris) {
                $sekretaris = $kartu;
            } elseif ((int) $pj['tingkat'] === 3) {
                $seksi[] = $kartu;
            }
        }

        // Fallback jika tabel pejabat_jabatan belum terisi
        if (!$pimpinan) {
            $pimpinan = current(array_filter($individu, fn ($p) => (int) $p['tingkat'] === 1)) ?: null;
        }
        if (!$sekretaris) {
            $sekretaris = current(array_filter($individu, fn ($p) => (int) $p['tingkat'] === 2)) ?: null;
        }
        if ($seksi === []) {
            $seksi = array_values(array_filter($individu, fn ($p) => (int) $p['tingkat'] === 3));
        }

        // Kelompokkan individu unik per unit kerja utama (tanpa menduplikasi individu)
        $perUnit = array_fill_keys(array_keys(UNIT_KERJA_PEJABAT), []);
        foreach ($individu as $p) {
            $uKey = $p['unit_kerja'] ?? match ((int) $p['tingkat']) {
                1 => 'pimpinan',
                2 => 'sekretariat',
                default => 'pemerintahan',
            };
            if (!isset($perUnit[$uKey])) $perUnit[$uKey] = [];
            $perUnit[$uKey][] = $p;
        }
        $perUnit = array_filter($perUnit);

        return [
            'struktur' => [
                'pimpinan'   => $pimpinan,
                'sekretaris' => $sekretaris,
                'seksi'      => $seksi,
            ],
            'perUnit'   => $perUnit,
            'individu'  => $individu,
            'statistik' => $this->statistik(),
        ];
    }
}
