<?php

namespace App\Services;

use App\Models\Santri;
use App\Models\RaportKmi;
use App\Models\Raport;
use App\Models\TahfidzProgress;
use App\Models\AkhlakPenilaian;
use App\Models\Presensi;

class FuzzySawService
{
    /**
     * Bobot default sesuai Tabel 2.2 Proposal Skripsi
     */
    protected array $defaultWeights = [
        'c1' => 0.20, // Nilai Akademik (Benefit)
        'c2' => 0.35, // Nilai Tahfidz (Benefit)
        'c3' => 0.35, // Akhlak / Perilaku (Benefit, Fuzzy)
        'c4' => 0.05, // Keaktifan Ekstrakurikuler (Benefit)
        'c5' => 0.05, // Ketidakhadiran / Pelanggaran (Cost)
    ];

    /**
     * Konversi nilai angka akhlak ke representasi crisp fuzzy segitiga
     * sesuai Tabel 3.11 & 3.13 proposal
     */
    public function fuzzifikasiAkhlak(float $nilaiAngka): array
    {
        if ($nilaiAngka >= 90) {
            return [
                'predikat'    => 'Sangat Baik',
                'segitiga'    => '(90; 95; 100)',
                'fuzzy_crisp' => 95.0,
            ];
        } elseif ($nilaiAngka >= 80) {
            return [
                'predikat'    => 'Baik',
                'segitiga'    => '(80; 85; 90)',
                'fuzzy_crisp' => 85.0,
            ];
        } elseif ($nilaiAngka >= 75) {
            return [
                'predikat'    => 'Cukup',
                'segitiga'    => '(75; 77.5; 80)',
                'fuzzy_crisp' => 77.5,
            ];
        } elseif ($nilaiAngka > 0) {
            return [
                'predikat'    => 'Kurang',
                'segitiga'    => '(55; 65; 75)',
                'fuzzy_crisp' => 65.0,
            ];
        }

        return [
            'predikat'    => 'Belum Ada',
            'segitiga'    => '(0; 0; 0)',
            'fuzzy_crisp' => 0.0,
        ];
    }

    /**
     * Ambil data mentah seluruh kriteria untuk setiap santri
     */
    public function getMatriksKeputusan(?int $kelasId = null): array
    {
        $query = Santri::with('kelas')->where('status', 'Aktif')->orderBy('nama_lengkap');
        if ($kelasId) {
            $query->where('kelas_id', $kelasId);
        }
        $santris = $query->get();

        $matriks = [];

        foreach ($santris as $santri) {
            // C1: Nilai Akademik dari Raport KMI
            $kmi = RaportKmi::where('no_induk', $santri->no_induk)->first();
            $c1 = 0;
            $c4 = 0;
            $diikuti = 0;

            if ($kmi && is_array($kmi->nilai_mapel)) {
                $tot = 0; $cnt = 0;
                foreach ($kmi->nilai_mapel as $m) {
                    if (isset($m['p_a']) && is_numeric($m['p_a']) && $m['p_a'] > 0) {
                        $tot += (float)$m['p_a'];
                        $cnt++;
                    }
                }
                $c1 = $cnt > 0 ? round($tot / $cnt, 2) : 0;
            }

            // C4: Ekstrakurikuler (rata-rata nilai ekskul yang diikuti santri)
            if ($kmi && is_array($kmi->ekstrakurikuler)) {
                $totalNilaiEkskul = 0;
                $jumlahNilaiValid = 0;
                foreach ($kmi->ekstrakurikuler as $e) {
                    $hasNama = !empty($e['nama']) && trim((string)$e['nama']) !== '';
                    $nilaiRaw = $e['nilai'] ?? null;
                    $hasNilaiNumeric = is_numeric($nilaiRaw) && (float)$nilaiRaw > 0;
                    if ($hasNama || $hasNilaiNumeric) {
                        $diikuti++;
                    }
                    if ($hasNilaiNumeric) {
                        $totalNilaiEkskul += (float)$nilaiRaw;
                        $jumlahNilaiValid++;
                    }
                }
                $c4 = $jumlahNilaiValid > 0 ? round($totalNilaiEkskul / $jumlahNilaiValid, 2) : 0;
            }

            // C2: Nilai Tahfidz (TahfidzProgress diprioritaskan, fallback ke Raport legacy)
            $progAvg = TahfidzProgress::where('santri_id', $santri->id)
                ->where('nilai_rata_rata', '>', 0)
                ->avg('nilai_rata_rata');

            if ($progAvg && $progAvg > 0) {
                $c2 = round((float)$progAvg, 2);
            } else {
                $rap = Raport::where('nama_santri', 'like', '%' . $santri->nama_lengkap . '%')->first();
                $c2 = $rap ? round(($rap->adab + $rap->kelancaran + $rap->tajwid + $rap->fashahah) / 4, 2) : 0;
            }

            // C3: Akhlak / Perilaku (Buku Mutabaah Harian + Fuzzifikasi)
            $akhlakAvg = AkhlakPenilaian::where('santri_id', $santri->id)->avg('nilai_angka');
            $c3Asli = $akhlakAvg ? round((float)$akhlakAvg, 2) : 0;
            $fuzzyData = $this->fuzzifikasiAkhlak($c3Asli);
            $c3Crisp = $fuzzyData['fuzzy_crisp'];

            // C5: Ketidakhadiran & Pelanggaran (Cost)
            // Kejadian = Alfa (Presensi) + Poin Pelanggaran Disiplin dari AkhlakPenilaian (4 - skor_kedisiplinan)
            $alfaCount = Presensi::where('santri_id', $santri->id)->where('status', 'Alfa')->count();
            $pelanggaranDisiplin = (int) AkhlakPenilaian::where('santri_id', $santri->id)
                ->where('skor_kedisiplinan', '<', 4)
                ->selectRaw('SUM(4 - skor_kedisiplinan) as total_poin')
                ->value('total_poin');
            $c5Kejadian = $alfaCount + $pelanggaranDisiplin;
            // Rumus Proposal: Kejadian + 1 (agar pembagi cost tidak nol)
            $c5 = $c5Kejadian + 1;

            $matriks[$santri->id] = [
                'santri'      => $santri,
                'c1'          => $c1,
                'c2'          => $c2,
                'c3_asli'     => $c3Asli,
                'c3_predikat' => $fuzzyData['predikat'],
                'c3_segitiga' => $fuzzyData['segitiga'],
                'c3'             => $c3Crisp,
                'c4'             => $c4,
                'c4_diikuti'     => $diikuti,
                'c5_kejadian'    => $c5Kejadian,
                'c5'             => $c5,
                'has_data'       => ($c1 > 0 || $c2 > 0 || $c3Crisp > 0 || $c4 > 0),
            ];
        }

        return $matriks;
    }

    /**
     * Hitung proses Fuzzy-SAW lengkap
     */
    public function hitungFuzzySaw(?int $kelasId = null, ?array $customWeights = null, bool $hanyaYangPunyaNilai = false): array
    {
        $weights = $customWeights ?? $this->defaultWeights;

        // 1. Matriks Keputusan X
        $matriksX = $this->getMatriksKeputusan($kelasId);

        if ($hanyaYangPunyaNilai) {
            $matriksX = array_filter($matriksX, fn($row) => $row['has_data']);
        }

        if (empty($matriksX)) {
            return [
                'matriks_x' => [],
                'matriks_r' => [],
                'ranking'   => [],
                'bobot'     => $weights,
                'max_min'   => [],
            ];
        }

        // 2. Cari Nilai Maksimum (Benefit: C1, C2, C3, C4) dan Minimum (Cost: C5)
        $maxC1 = max(array_column($matriksX, 'c1')) ?: 1;
        $maxC2 = max(array_column($matriksX, 'c2')) ?: 1;
        $maxC3 = max(array_column($matriksX, 'c3')) ?: 1;
        $maxC4 = max(array_column($matriksX, 'c4')) ?: 1;
        $minC5 = min(array_column($matriksX, 'c5')) ?: 1;

        $maxMin = [
            'max_c1' => $maxC1,
            'max_c2' => $maxC2,
            'max_c3' => $maxC3,
            'max_c4' => $maxC4,
            'min_c5' => $minC5,
        ];

        // 3. Normalisasi Matriks R dan Hitung Nilai Preferensi V
        $matriksR = [];
        $ranking  = [];

        foreach ($matriksX as $santriId => $row) {
            // Normalisasi Benefit
            $r1 = $maxC1 > 0 ? round($row['c1'] / $maxC1, 4) : 0;
            $r2 = $maxC2 > 0 ? round($row['c2'] / $maxC2, 4) : 0;
            $r3 = $maxC3 > 0 ? round($row['c3'] / $maxC3, 4) : 0;
            $r4 = $maxC4 > 0 ? round($row['c4'] / $maxC4, 4) : 0;

            // Normalisasi Cost: min / nilai
            $r5 = $row['c5'] > 0 ? round($minC5 / $row['c5'], 4) : 0;

            $matriksR[$santriId] = [
                'santri' => $row['santri'],
                'r1'     => $r1,
                'r2'     => $r2,
                'r3'     => $r3,
                'r4'     => $r4,
                'r5'     => $r5,
            ];

            // Hitung Kontribusi Masing-masing Kriteria: w_j * r_ij
            $k1 = round($weights['c1'] * $r1, 4);
            $k2 = round($weights['c2'] * $r2, 4);
            $k3 = round($weights['c3'] * $r3, 4);
            $k4 = round($weights['c4'] * $r4, 4);
            $k5 = round($weights['c5'] * $r5, 4);

            // Nilai Preferensi Akhir V_i
            $nilaiV = round($k1 + $k2 + $k3 + $k4 + $k5, 4);

            // Analisis Keunggulan untuk Transparansi
            $kontribusiList = [
                'Nilai Akademik (C1)'    => $k1,
                'Nilai Tahfidz (C2)'     => $k2,
                'Akhlak & Perilaku (C3)' => $k3,
                'Ekstrakurikuler (C4)'   => $k4,
                'Disiplin Kehadiran (C5)'=> $k5,
            ];
            arsort($kontribusiList);
            $kriteriaUtama = array_key_first($kontribusiList);

            $ranking[] = [
                'santri_id'     => $santriId,
                'santri'        => $row['santri'],
                'nama_lengkap'  => $row['santri']->nama_lengkap,
                'nis'           => $row['santri']->no_induk,
                'kelas'         => $row['santri']->kelas->nama_kelas ?? '-',
                'no_wa_ortu'    => $row['santri']->no_wa_ortu,
                'nilai_v'       => $nilaiV,
                'kontribusi'    => [
                    'c1' => $k1,
                    'c2' => $k2,
                    'c3' => $k3,
                    'c4' => $k4,
                    'c5' => $k5,
                ],
                'r'             => $matriksR[$santriId],
                'x'             => $row,
                'kriteria_utama'=> $kriteriaUtama,
            ];
        }

        // Urutkan dari nilai preferensi tertinggi ke terendah
        usort($ranking, fn($a, $b) => $b['nilai_v'] <=> $a['nilai_v']);

        // Beri nomor peringkat
        foreach ($ranking as $idx => &$item) {
            $item['rank'] = $idx + 1;
            if ($item['rank'] === 1) {
                $item['kategori'] = 'Santri Berprestasi Terbaik I';
                $item['badge_class'] = 'bg-primary';
            } elseif ($item['rank'] === 2) {
                $item['kategori'] = 'Santri Berprestasi Terbaik II';
                $item['badge_class'] = 'bg-success';
            } elseif ($item['rank'] === 3) {
                $item['kategori'] = 'Santri Berprestasi Terbaik III';
                $item['badge_class'] = 'bg-info';
            } elseif ($item['rank'] <= 10) {
                $item['kategori'] = 'Santri Berprestasi Madya';
                $item['badge_class'] = 'bg-secondary';
            } else {
                $item['kategori'] = 'Santri Berprestasi Harapan';
                $item['badge_class'] = 'bg-light text-dark border';
            }
        }

        return [
            'matriks_x' => $matriksX,
            'matriks_r' => $matriksR,
            'ranking'   => $ranking,
            'bobot'     => $weights,
            'max_min'   => $maxMin,
        ];
    }
}

