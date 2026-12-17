<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Santri;
use App\Models\WaNotificationLog;
use App\Services\FuzzySawService;
use App\Services\FonnteService;
use Illuminate\Http\Request;

class SpkController extends Controller
{
    protected FuzzySawService $fuzzySaw;
    protected FonnteService $fonnte;

    public function __construct(FuzzySawService $fuzzySaw, FonnteService $fonnte)
    {
        $this->fuzzySaw = $fuzzySaw;
        $this->fonnte = $fonnte;
    }

    /**
     * Dashboard SPK Pemilihan Santri Berprestasi
     */
    public function index(Request $request)
    {
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $kelasId = $request->filled('kelas_id') ? (int)$request->kelas_id : null;
        $hanyaYangPunyaNilai = $request->get('filter_data', 'has_data') === 'has_data';

        // Bobot kriteria (bisa disimulasikan dari request atau gunakan default skripsi)
        $customWeights = null;
        if ($request->has('w_c1')) {
            $customWeights = [
                'c1' => (float)$request->input('w_c1', 0.20),
                'c2' => (float)$request->input('w_c2', 0.35),
                'c3' => (float)$request->input('w_c3', 0.35),
                'c4' => (float)$request->input('w_c4', 0.05),
                'c5' => (float)$request->input('w_c5', 0.05),
            ];
        }

        $hasilSpk = $this->fuzzySaw->hitungFuzzySaw($kelasId, $customWeights, $hanyaYangPunyaNilai);

        return view('admin.spk.index', [
            'kelasList'           => $kelasList,
            'kelasId'             => $kelasId,
            'hanyaYangPunyaNilai' => $hanyaYangPunyaNilai,
            'ranking'             => $hasilSpk['ranking'],
            'matriksX'            => $hasilSpk['matriks_x'],
            'matriksR'            => $hasilSpk['matriks_r'],
            'bobot'               => $hasilSpk['bobot'],
            'maxMin'              => $hasilSpk['max_min'],
            'activeTab'           => $request->get('tab', 'ranking'),
        ]);
    }

    /**
     * Detail Transparansi Keputusan (AJAX Modal)
     */
    public function transparansi($santriId, Request $request)
    {
        $santri = Santri::with('kelas')->findOrFail($santriId);
        $hasilSpk = $this->fuzzySaw->hitungFuzzySaw(null, null, false);

        $selectedItem = null;
        foreach ($hasilSpk['ranking'] as $item) {
            if ($item['santri_id'] == $santriId) {
                $selectedItem = $item;
                break;
            }
        }

        if (!$selectedItem) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        // Susun teks penjelasan otomatis (Explainable AI / Transparansi Keputusan)
        $penjelasan = $this->generatePenjelasanTransparansi($selectedItem, $hasilSpk['bobot']);

        return response()->json([
            'success'    => true,
            'santri'     => $selectedItem,
            'penjelasan' => $penjelasan,
            'bobot'      => $hasilSpk['bobot'],
        ]);
    }

    /**
     * Cetak Berita Acara / Laporan Hasil SPK
     */
    public function cetak(Request $request)
    {
        $kelasId = $request->filled('kelas_id') ? (int)$request->kelas_id : null;
        $hanyaYangPunyaNilai = $request->get('filter_data', 'has_data') === 'has_data';
        $hasilSpk = $this->fuzzySaw->hitungFuzzySaw($kelasId, null, $hanyaYangPunyaNilai);

        $kelas = $kelasId ? Kelas::find($kelasId) : null;

        return view('admin.spk.cetak', [
            'ranking'  => $hasilSpk['ranking'],
            'bobot'    => $hasilSpk['bobot'],
            'kelas'    => $kelas,
            'tanggal'  => now(),
        ]);
    }

    /**
     * Kirim Notifikasi Pengumuman Santri Berprestasi ke WhatsApp Orang Tua
     */
    public function kirimWa(Request $request)
    {
        $request->validate([
            'santri_id' => 'required|exists:santris,id',
            'ranking'   => 'required|integer',
            'nilai_v'   => 'required|numeric',
            'kategori'  => 'required|string',
        ]);

        $santri = Santri::with('kelas')->findOrFail($request->santri_id);

        if (empty($santri->no_wa_ortu)) {
            return redirect()->back()->with('warning', "Nomor WhatsApp orang tua {$santri->nama_lengkap} belum terisi.");
        }

        $kelas = $santri->kelas?->nama_kelas ?? '-';
        $pesan = "Assalamu'alaikum Wr. Wb.\n\n"
            . "*PENGUMUMAN SANTRI BERPRESTASI*\n"
            . "Pondok Pesantren Tahfidzul Qur'an Makkah Madinatul Qur'an (PPTQ MMQ) Pacitan\n\n"
            . "Kepada Yth. Orang Tua / Wali dari:\n"
            . "Nama    : *{$santri->nama_lengkap}*\n"
            . "Kelas   : {$kelas}\n"
            . "NIS     : {$santri->no_induk}\n\n"
            . "Alhamdulillah, berdasarkan evaluasi komprehensif Sistem Pendukung Keputusan (Fuzzy-SAW) yang mencakup Nilai Akademik, Capaian Tahfidz, Penilaian Akhlak, Ekstrakurikuler, dan Kedisiplinan Kehadiran, ananda berhasil meraih:\n\n"
            . "🏆 *{$request->kategori}*\n"
            . "Peringkat : *Ke-{$request->ranking}*\n"
            . "Skor Akhir: *{$request->nilai_v}*\n\n"
            . "Semoga pencapaian ini menjadi penyemangat ananda untuk terus istiqomah dalam menuntut ilmu, menghafal Al-Qur'an, dan berakhlakul karimah.\n\n"
            . "Wassalamu'alaikum Wr. Wb.\n\n"
            . "_Pimpinan PPTQ MMQ Pacitan_";

        $result = $this->fonnte->send($santri->no_wa_ortu, $pesan);

        WaNotificationLog::create([
            'santri_id'     => $santri->id,
            'no_wa_tujuan'  => $this->fonnte->formatNomor($santri->no_wa_ortu),
            'jenis_pesan'   => 'prestasi',
            'pesan'         => $pesan,
            'status'        => $result['success'] ? 'terkirim' : 'gagal',
            'catatan_error' => $result['success'] ? null : $result['message'],
            'dikirim_pada'  => now(),
        ]);

        if ($result['success']) {
            return redirect()->back()->with('success', "Notifikasi penetapan prestasi berhasil dikirimkan ke WhatsApp orang tua {$santri->nama_lengkap}.");
        } else {
            return redirect()->back()->with('warning', "Gagal mengirim WhatsApp: " . $result['message']);
        }
    }

    /**
     * Generator kalimat penjelasan transparansi keputusan
     */
    protected function generatePenjelasanTransparansi(array $item, array $bobot): string
    {
        $nama = $item['nama_lengkap'];
        $v = $item['nilai_v'];
        $rank = $item['rank'];
        $k = $item['kontribusi'];
        $r = $item['r'];

        $k1Pct = $v > 0 ? round(($k['c1'] / $v) * 100, 1) : 0;
        $k2Pct = $v > 0 ? round(($k['c2'] / $v) * 100, 1) : 0;
        $k3Pct = $v > 0 ? round(($k['c3'] / $v) * 100, 1) : 0;
        $k4Pct = $v > 0 ? round(($k['c4'] / $v) * 100, 1) : 0;
        $k5Pct = $v > 0 ? round(($k['c5'] / $v) * 100, 1) : 0;

        $dominant = [];
        if ($k2Pct >= 30) $dominant[] = "Capaian Tahfidz ({$k2Pct}%)";
        if ($k3Pct >= 30) $dominant[] = "Akhlak & Perilaku ({$k3Pct}%)";
        if ($k1Pct >= 20) $dominant[] = "Prestasi Akademik KMI ({$k1Pct}%)";

        $dominantStr = !empty($dominant) ? implode(' dan ', $dominant) : 'keseimbangan seluruh aspek penilaian';

        return "Santri atas nama {$nama} menduduki Peringkat {$rank} dengan Nilai Preferensi {$v}. Faktor utama penentu keunggulan santri ini bertumpu pada {$dominantStr}. Pada kriteria Tahfidz ternormalisasi sebesar {$r['r2']}, Akhlak Fuzzy sebesar {$r['r3']}, dan Akademik sebesar {$r['r1']}.";
    }
}

