<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\WaNotificationLog;
use App\Services\FonnteService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class WhatsappController extends Controller
{
    protected FonnteService $fonnte;

    public function __construct(FonnteService $fonnte)
    {
        $this->fonnte = $fonnte;
    }

    // ─────────────────────────────────────────────────────────
    // Riwayat Log
    // ─────────────────────────────────────────────────────────

    public function riwayat(Request $request)
    {
        $query = WaNotificationLog::with('santri')
            ->orderByDesc('dikirim_pada');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('jenis')) {
            $query->where('jenis_pesan', $request->jenis);
        }
        if ($request->filled('tanggal')) {
            $query->whereDate('dikirim_pada', $request->tanggal);
        }

        $logs = $query->paginate(30)->withQueryString();

        return view('admin.whatsapp.riwayat', compact('logs'));
    }

    // ─────────────────────────────────────────────────────────
    // Kirim Mingguan
    // ─────────────────────────────────────────────────────────

    public function kirimMingguan(Request $request)
    {
        $request->validate([
            'santri_id'   => 'nullable|exists:santris,id',
            'kelas_id'    => 'nullable|exists:kelas,id',
            'tgl_mulai'   => 'nullable|date',
            'tgl_selesai' => 'nullable|date',
        ]);

        $tglMulai   = $request->filled('tgl_mulai')
            ? Carbon::parse($request->tgl_mulai)->startOfDay()
            : Carbon::now()->subDays(7)->startOfDay();
        $tglSelesai = $request->filled('tgl_selesai')
            ? Carbon::parse($request->tgl_selesai)->endOfDay()
            : Carbon::now()->endOfDay();

        $query = Santri::with(['kelas', 'tahfidzProgress' => function ($q) use ($tglMulai, $tglSelesai) {
            $q->whereBetween('tanggal', [$tglMulai->toDateString(), $tglSelesai->toDateString()]);
        }])->whereNotNull('no_wa_ortu')->where('no_wa_ortu', '!=', '');

        if ($request->filled('santri_id')) {
            $query->where('id', $request->santri_id);
        } elseif ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        $santris = $query->get();
        $berhasil = 0;
        $gagal    = 0;

        foreach ($santris as $santri) {
            $pesan = $this->buildPesanMingguan($santri, $tglMulai, $tglSelesai);
            $result = $this->fonnte->send($santri->no_wa_ortu, $pesan);

            WaNotificationLog::create([
                'santri_id'    => $santri->id,
                'no_wa_tujuan' => $this->fonnte->formatNomor($santri->no_wa_ortu),
                'jenis_pesan'  => 'mingguan',
                'pesan'        => $pesan,
                'status'       => $result['success'] ? 'terkirim' : 'gagal',
                'catatan_error'=> $result['success'] ? null : $result['message'],
                'dikirim_pada' => now(),
            ]);

            $result['success'] ? $berhasil++ : $gagal++;
        }

        $msg = "Pengiriman selesai. Berhasil: {$berhasil}, Gagal: {$gagal}.";

        return redirect()->back()->with(
            $gagal === 0 ? 'success' : 'warning',
            $msg
        );
    }

    // ─────────────────────────────────────────────────────────
    // Kirim Semester
    // ─────────────────────────────────────────────────────────

    public function kirimSemester(Request $request)
    {
        $request->validate([
            'santri_id'       => 'nullable|exists:santris,id',
            'kelas_id'        => 'nullable|exists:kelas,id',
            'semester'        => 'required|in:1,2',
            'tahun_pelajaran' => 'required|string',
        ]);

        // Semester 1: Juli–Desember, Semester 2: Januari–Juni
        $tahun = (int) explode('/', $request->tahun_pelajaran)[0];
        if ($request->semester == '1') {
            $tglMulai   = Carbon::create($tahun, 7, 1)->startOfDay();
            $tglSelesai = Carbon::create($tahun, 12, 31)->endOfDay();
        } else {
            $tglMulai   = Carbon::create($tahun + 1, 1, 1)->startOfDay();
            $tglSelesai = Carbon::create($tahun + 1, 6, 30)->endOfDay();
        }

        $query = Santri::with(['kelas', 'tahfidzProgress' => function ($q) use ($tglMulai, $tglSelesai) {
            $q->whereBetween('tanggal', [$tglMulai->toDateString(), $tglSelesai->toDateString()]);
        }])->whereNotNull('no_wa_ortu')->where('no_wa_ortu', '!=', '');

        if ($request->filled('santri_id')) {
            $query->where('id', $request->santri_id);
        } elseif ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }

        $santris  = $query->get();
        $berhasil = 0;
        $gagal    = 0;

        foreach ($santris as $santri) {
            $pesan  = $this->buildPesanSemester($santri, $request->semester, $request->tahun_pelajaran, $tglMulai, $tglSelesai);
            $result = $this->fonnte->send($santri->no_wa_ortu, $pesan);

            WaNotificationLog::create([
                'santri_id'    => $santri->id,
                'no_wa_tujuan' => $this->fonnte->formatNomor($santri->no_wa_ortu),
                'jenis_pesan'  => 'semester',
                'pesan'        => $pesan,
                'status'       => $result['success'] ? 'terkirim' : 'gagal',
                'catatan_error'=> $result['success'] ? null : $result['message'],
                'dikirim_pada' => now(),
            ]);

            $result['success'] ? $berhasil++ : $gagal++;
        }

        $msg = "Pengiriman selesai. Berhasil: {$berhasil}, Gagal: {$gagal}.";

        return redirect()->back()->with(
            $gagal === 0 ? 'success' : 'warning',
            $msg
        );
    }

    // ─────────────────────────────────────────────────────────
    // Build Pesan & Helper
    // ─────────────────────────────────────────────────────────

    public function formatPredikatMutu(float $rata): string
    {
        if ($rata >= 90) return 'Mumtaz (A)';
        if ($rata >= 80) return 'Jayyid Jiddan (B)';
        if ($rata >= 70) return 'Jayyid (C)';
        if ($rata > 0)  return 'Maqbul (D)';
        return '-';
    }

    public function buildPesanMingguan(Santri $santri, $tglMulai, $tglSelesai): string
    {
        $progresses = $santri->tahfidzProgress;

        $totalZiyadah  = $progresses->filter(fn($p) => stripos($p->jenis_setoran, 'ziyadah') !== false)->sum('jumlah_halaman');
        $totalMurajaah = $progresses->filter(fn($p) => stripos($p->jenis_setoran, 'muraja') !== false)->sum('jumlah_halaman');
        $totalSetoran  = $progresses->count();

        $denganNilai = $progresses->filter(fn($p) => $p->nilai_rata_rata > 0);
        $rataAdab       = $denganNilai->avg('nilai_adab') ?? 0;
        $rataKelancaran = $denganNilai->avg('nilai_kelancaran') ?? 0;
        $rataTajwid     = $denganNilai->avg('nilai_tajwid') ?? 0;
        $rataFashahah   = $denganNilai->avg('nilai_fashahah') ?? 0;
        $rataTotal      = $denganNilai->avg('nilai_rata_rata') ?? 0;
        $predikat       = $this->formatPredikatMutu($rataTotal);

        $lastSetoran = $progresses->sortByDesc('tanggal')->first();
        $materiTerakhir = '-';
        if ($lastSetoran) {
            $materiTerakhir = ($lastSetoran->surat_mulai ?? ('Juz ' . $lastSetoran->juz_mulai));
            if ($lastSetoran->ayat_mulai && $lastSetoran->ayat_selesai) {
                $materiTerakhir .= " (Ayat {$lastSetoran->ayat_mulai}-{$lastSetoran->ayat_selesai})";
            }
        }

        $kelas = $santri->kelas?->nama_kelas ?? '-';

        return "Assalamu'alaikum Wr. Wb.\n\n"
            . "*LAPORAN HAFALAN MINGGUAN (PEKANAN)*\n"
            . "Nama   : {$santri->nama_lengkap}\n"
            . "Kelas  : {$kelas}\n"
            . "Periode: " . Carbon::parse($tglMulai)->format('d/m/Y') . " - " . Carbon::parse($tglSelesai)->format('d/m/Y') . "\n\n"
            . "*Capaian Hafalan Pekan Ini:*\n"
            . "- Total Frekuensi : {$totalSetoran}x setoran\n"
            . "- Setoran Ziyadah : " . number_format($totalZiyadah, 1) . " halaman\n"
            . "- Setoran Murajaah: " . number_format($totalMurajaah, 1) . " halaman\n"
            . "- Setoran Terakhir: {$materiTerakhir}\n\n"
            . "*Nilai Mutu Rata-Rata Pekan Ini:*\n"
            . "- Nilai Akhir : " . number_format($rataTotal, 1) . " ({$predikat})\n"
            . "  * Adab       : " . number_format($rataAdab, 1) . "\n"
            . "  * Kelancaran : " . number_format($rataKelancaran, 1) . "\n"
            . "  * Tajwid     : " . number_format($rataTajwid, 1) . "\n"
            . "  * Fashahah   : " . number_format($rataFashahah, 1) . "\n\n"
            . "Semoga ananda terus istiqomah dalam menjaga dan menambah hafalan Al-Qur'an.\n"
            . "Wassalamu'alaikum Wr. Wb.\n\n"
            . "_PPTQ MMQ Pacitan_";
    }

    public function buildPesanSemester(Santri $santri, $semester, $tahunPelajaran, $tglMulai, $tglSelesai): string
    {
        $progresses = $santri->tahfidzProgress;

        $totalZiyadah  = $progresses->filter(fn($p) => stripos($p->jenis_setoran, 'ziyadah') !== false)->sum('jumlah_halaman');
        $totalMurajaah = $progresses->filter(fn($p) => stripos($p->jenis_setoran, 'muraja') !== false)->sum('jumlah_halaman');
        $totalSetoran  = $progresses->count();
        $estimasiJuz   = round($totalZiyadah / 20, 1); // 1 juz ~20 halaman

        $denganNilai = $progresses->filter(fn($p) => $p->nilai_rata_rata > 0);
        $rataAdab       = $denganNilai->avg('nilai_adab') ?? 0;
        $rataKelancaran = $denganNilai->avg('nilai_kelancaran') ?? 0;
        $rataTajwid     = $denganNilai->avg('nilai_tajwid') ?? 0;
        $rataFashahah   = $denganNilai->avg('nilai_fashahah') ?? 0;
        $rataTotal      = $denganNilai->avg('nilai_rata_rata') ?? 0;
        $predikat       = $this->formatPredikatMutu($rataTotal);

        $lastSetoran = $progresses->sortByDesc('tanggal')->first();
        $materiTerakhir = '-';
        if ($lastSetoran) {
            $materiTerakhir = ($lastSetoran->surat_mulai ?? ('Juz ' . $lastSetoran->juz_mulai));
            if ($lastSetoran->ayat_mulai && $lastSetoran->ayat_selesai) {
                $materiTerakhir .= " (Ayat {$lastSetoran->ayat_mulai}-{$lastSetoran->ayat_selesai})";
            }
        }

        $kelas    = $santri->kelas?->nama_kelas ?? '-';
        $smtLabel = $semester == 1 ? 'Ganjil' : 'Genap';
        $periodeLabel = $semester == 1 ? 'Juli - Desember' : 'Januari - Juni';

        return "Assalamu'alaikum Wr. Wb.\n\n"
            . "*LAPORAN HAFALAN AKHIR SEMESTER*\n"
            . "Nama     : {$santri->nama_lengkap}\n"
            . "Kelas    : {$kelas}\n"
            . "Semester : {$smtLabel} ({$periodeLabel}) - T.A. {$tahunPelajaran}\n\n"
            . "*Akumulasi Capaian Semester:*\n"
            . "- Total Kehadiran Setoran : {$totalSetoran}x setoran\n"
            . "- Total Ziyadah (Baru)    : " . number_format($totalZiyadah, 1) . " halaman\n"
            . "- Total Muraja'ah         : " . number_format($totalMurajaah, 1) . " halaman\n"
            . "- Estimasi Capaian        : {$estimasiJuz} Juz Al-Qur'an\n"
            . "- Posisi Capaian Terakhir : {$materiTerakhir}\n\n"
            . "*Nilai Mutu Rata-Rata Satu Semester:*\n"
            . "- Nilai Akhir Semester : " . number_format($rataTotal, 1) . " ({$predikat})\n"
            . "  * Rata-rata Adab       : " . number_format($rataAdab, 1) . "\n"
            . "  * Rata-rata Kelancaran : " . number_format($rataKelancaran, 1) . "\n"
            . "  * Rata-rata Tajwid     : " . number_format($rataTajwid, 1) . "\n"
            . "  * Rata-rata Fashahah   : " . number_format($rataFashahah, 1) . "\n\n"
            . "Barakallah fiikum atas ikhtiar ananda selama satu semester ini.\n"
            . "Wassalamu'alaikum Wr. Wb.\n\n"
            . "_PPTQ MMQ Pacitan_";
    }
}
