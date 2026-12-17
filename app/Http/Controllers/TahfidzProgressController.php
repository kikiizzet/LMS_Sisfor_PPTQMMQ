<?php

namespace App\Http\Controllers;

use App\Models\TahfidzProgress;
use App\Models\Santri;
use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TahfidzProgressController extends Controller
{
    /**
     * Halaman Utama: Daftar Mutabaah & Riwayat Setoran Hafalan
     */
    public function index(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $kelasId = $request->input('kelas_id');
        $search = $request->input('search');
        $jenisSetoran = $request->input('jenis_setoran');

        $query = TahfidzProgress::with(['santri.kelas', 'guru']);

        if ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($kelasId) {
            $query->whereHas('santri', function ($q) use ($kelasId) {
                $q->where('kelas_id', $kelasId);
            });
        }

        if ($jenisSetoran) {
            $query->where('jenis_setoran', $jenisSetoran);
        }

        if ($search) {
            $query->whereHas('santri', function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('no_induk', 'like', "%{$search}%");
            });
        }

        $progressList = $query->latest('updated_at')->paginate(20)->withQueryString();

        // Statistik tanggal terpilih
        $totalSetoranHariIni = TahfidzProgress::whereDate('tanggal', $tanggal)->count();
        $totalSantriHariIni = TahfidzProgress::whereDate('tanggal', $tanggal)->distinct('santri_id')->count('santri_id');
        $totalHalamanHariIni = TahfidzProgress::whereDate('tanggal', $tanggal)->sum('jumlah_halaman');
        $totalZiyadahHariIni = TahfidzProgress::whereDate('tanggal', $tanggal)->where('jenis_setoran', 'Ziyadah')->count();
        $totalMurajaahHariIni = TahfidzProgress::whereDate('tanggal', $tanggal)->where('jenis_setoran', "Muraja'ah")->count();

        $kelasList = Kelas::where('is_active', true)->get();

        return view('admin.tahfidz_progress.index', compact(
            'progressList',
            'tanggal',
            'kelasId',
            'search',
            'jenisSetoran',
            'kelasList',
            'totalSetoranHariIni',
            'totalSantriHariIni',
            'totalHalamanHariIni',
            'totalZiyadahHariIni',
            'totalMurajaahHariIni'
        ));
    }

    /**
     * Form Tambah Setoran Hafalan Santri
     */
    public function create(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $santriId = $request->input('santri_id');
        $kelasId = $request->input('kelas_id');

        $gurus = Guru::where('is_active', true)->orderBy('nama')->get();
        $kelasList = Kelas::where('is_active', true)->get();
        $santris = Santri::where('status', 'Aktif')->orderBy('nama_lengkap')->get();

        $daftarSurat = $this->getDaftarSurat();

        return view('admin.tahfidz_progress.create', compact(
            'tanggal',
            'santriId',
            'kelasId',
            'gurus',
            'kelasList',
            'santris',
            'daftarSurat'
        ));
    }

    /**
     * Simpan Data Setoran Hafalan Santri
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'santri_id' => 'required|exists:santris,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'tanggal' => 'required|date',
            'jenis_setoran' => 'required|string|in:Ziyadah,Muraja\'ah,Ujian Juz',
            'juz_mulai' => 'nullable|integer|min:1|max:30',
            'juz_selesai' => 'nullable|integer|min:1|max:30',
            'surat_mulai' => 'nullable|string|max:100',
            'ayat_mulai' => 'nullable|integer|min:1',
            'surat_selesai' => 'nullable|string|max:100',
            'ayat_selesai' => 'nullable|integer|min:1',
            'jumlah_halaman' => 'required|numeric|min:0.1|max:604',
            'nilai_adab' => 'required|numeric|between:1,100',
            'nilai_kelancaran' => 'required|numeric|between:1,100',
            'nilai_tajwid' => 'required|numeric|between:1,100',
            'nilai_fashahah' => 'required|numeric|between:1,100',
            'keterangan' => 'nullable|string',
        ]);

        $hasil = TahfidzProgress::hitungMutuDanRataRata(
            $validated['nilai_adab'],
            $validated['nilai_kelancaran'],
            $validated['nilai_tajwid'],
            $validated['nilai_fashahah']
        );

        $dataToSave = array_merge($validated, $hasil);

        $progress = TahfidzProgress::create($dataToSave);

        return redirect()->route('admin.tahfidz-progress.index', ['tanggal' => $progress->tanggal->toDateString()])
            ->with('success', 'Progress setoran hafalan santri berhasil dicatat beserta nilai adab, kelancaran, tajwid, dan fashahah.');
    }

    /**
     * Form Edit Data Setoran
     */
    public function edit($id)
    {
        $progress = TahfidzProgress::with('santri.kelas')->findOrFail($id);
        $gurus = Guru::where('is_active', true)->orderBy('nama')->get();
        $santris = Santri::where('status', 'Aktif')->orderBy('nama_lengkap')->get();
        $daftarSurat = $this->getDaftarSurat();

        return view('admin.tahfidz_progress.edit', compact('progress', 'gurus', 'santris', 'daftarSurat'));
    }

    /**
     * Update Data Setoran
     */
    public function update(Request $request, $id)
    {
        $progress = TahfidzProgress::findOrFail($id);

        $validated = $request->validate([
            'santri_id' => 'required|exists:santris,id',
            'guru_id' => 'nullable|exists:gurus,id',
            'tanggal' => 'required|date',
            'jenis_setoran' => 'required|string|in:Ziyadah,Muraja\'ah,Ujian Juz',
            'juz_mulai' => 'nullable|integer|min:1|max:30',
            'juz_selesai' => 'nullable|integer|min:1|max:30',
            'surat_mulai' => 'nullable|string|max:100',
            'ayat_mulai' => 'nullable|integer|min:1',
            'surat_selesai' => 'nullable|string|max:100',
            'ayat_selesai' => 'nullable|integer|min:1',
            'jumlah_halaman' => 'required|numeric|min:0.1|max:604',
            'nilai_adab' => 'required|numeric|between:1,100',
            'nilai_kelancaran' => 'required|numeric|between:1,100',
            'nilai_tajwid' => 'required|numeric|between:1,100',
            'nilai_fashahah' => 'required|numeric|between:1,100',
            'keterangan' => 'nullable|string',
        ]);

        $hasil = TahfidzProgress::hitungMutuDanRataRata(
            $validated['nilai_adab'],
            $validated['nilai_kelancaran'],
            $validated['nilai_tajwid'],
            $validated['nilai_fashahah']
        );

        $progress->update(array_merge($validated, $hasil));

        return redirect()->route('admin.tahfidz-progress.index', ['tanggal' => $progress->tanggal->toDateString()])
            ->with('success', 'Data setoran hafalan berhasil diperbarui.');
    }

    /**
     * Hapus Data Setoran
     */
    public function destroy($id)
    {
        $progress = TahfidzProgress::findOrFail($id);
        $tanggal = $progress->tanggal ? $progress->tanggal->toDateString() : date('Y-m-d');
        $progress->delete();

        return redirect()->route('admin.tahfidz-progress.index', ['tanggal' => $tanggal])
            ->with('success', 'Data setoran hafalan berhasil dihapus.');
    }

    /**
     * Rekapitulasi Progres Capaian Hafalan Seluruh Santri
     */
    public function rekap(Request $request)
    {
        $kelasId = $request->input('kelas_id');
        $kelasList = Kelas::where('is_active', true)->get();

        $query = Santri::with(['kelas', 'tahfidzProgress'])
            ->where('status', 'Aktif');

        if ($kelasId) {
            $query->where('kelas_id', $kelasId);
        }

        $santris = $query->orderBy('nama_lengkap')->get();

        $rekapData = $santris->map(function ($santri) {
            $records = $santri->tahfidzProgress;
            $totalSetoran = $records->count();
            $totalHalamanZiyadah = $records->where('jenis_setoran', 'Ziyadah')->sum('jumlah_halaman');
            $totalHalamanMurajaah = $records->where('jenis_setoran', "Muraja'ah")->sum('jumlah_halaman');
            $totalHalaman = $records->sum('jumlah_halaman');

            // Rata-rata nilai komponen
            $rataNilai = $totalSetoran > 0 ? round($records->avg('nilai_rata_rata'), 2) : 0;
            $rataAdab = $totalSetoran > 0 ? round($records->avg('nilai_adab'), 1) : 0;
            $rataKelancaran = $totalSetoran > 0 ? round($records->avg('nilai_kelancaran'), 1) : 0;
            $rataTajwid = $totalSetoran > 0 ? round($records->avg('nilai_tajwid'), 1) : 0;
            $rataFashahah = $totalSetoran > 0 ? round($records->avg('nilai_fashahah'), 1) : 0;

            // Setoran terakhir
            $lastProgress = $records->sortByDesc('tanggal')->first();
            $estimasiJuz = round($totalHalamanZiyadah / 20, 1);

            return (object) [
                'santri' => $santri,
                'total_setoran' => $totalSetoran,
                'total_halaman_ziyadah' => $totalHalamanZiyadah,
                'total_halaman_murajaah' => $totalHalamanMurajaah,
                'total_halaman' => $totalHalaman,
                'rata_nilai' => $rataNilai,
                'rata_adab' => $rataAdab,
                'rata_kelancaran' => $rataKelancaran,
                'rata_tajwid' => $rataTajwid,
                'rata_fashahah' => $rataFashahah,
                'estimasi_juz' => $estimasiJuz,
                'setoran_terakhir' => $lastProgress,
            ];
        });

        return view('admin.tahfidz_progress.rekap', compact('rekapData', 'kelasList', 'kelasId'));
    }

    /**
     * Daftar Surat dalam Al-Qur'an (1 - 114)
     */
    private function getDaftarSurat()
    {
        return [
            1 => 'Al-Fatihah', 2 => 'Al-Baqarah', 3 => 'Ali \'Imran', 4 => 'An-Nisa\'', 5 => 'Al-Ma\'idah',
            6 => 'Al-An\'am', 7 => 'Al-A\'raf', 8 => 'Al-Anfal', 9 => 'At-Taubah', 10 => 'Yunus',
            11 => 'Hud', 12 => 'Yusuf', 13 => 'Ar-Ra\'d', 14 => 'Ibrahim', 15 => 'Al-Hijr',
            16 => 'An-Nahl', 17 => 'Al-Isra\'', 18 => 'Al-Kahf', 19 => 'Maryam', 20 => 'Ta-Ha',
            21 => 'Al-Anbiya\'', 22 => 'Al-Hajj', 23 => 'Al-Mu\'minun', 24 => 'An-Nur', 25 => 'Al-Furqan',
            26 => 'Asy-Syu\'ara\'', 27 => 'An-Naml', 28 => 'Al-Qashash', 29 => 'Al-\'Ankabut', 30 => 'Ar-Rum',
            31 => 'Luqman', 32 => 'As-Sajdah', 33 => 'Al-Ahzab', 34 => 'Saba\'', 35 => 'Fathir',
            36 => 'Ya-Sin', 37 => 'Ash-Shaffat', 38 => 'Shad', 39 => 'Az-Zumar', 40 => 'Ghafir',
            41 => 'Fushshilat', 42 => 'Asy-Syura', 43 => 'Az-Zukhruf', 44 => 'Ad-Dukhan', 45 => 'Al-Jatsiyah',
            46 => 'Al-Ahqaf', 47 => 'Muhammad', 48 => 'Al-Fath', 49 => 'Al-Hujurat', 50 => 'Qaf',
            51 => 'Adz-Dzariyat', 52 => 'Ath-Thur', 53 => 'An-Najm', 54 => 'Al-Qamar', 55 => 'Ar-Rahman',
            56 => 'Al-Waqi\'ah', 57 => 'Al-Hadid', 58 => 'Al-Mujadilah', 59 => 'Al-Hasyr', 60 => 'Al-Mumtahanah',
            61 => 'Ash-Shaff', 62 => 'Al-Jumu\'ah', 63 => 'Al-Munafiqun', 64 => 'At-Taghabun', 65 => 'Ath-Thalaq',
            66 => 'At-Tahrim', 67 => 'Al-Mulk', 68 => 'Al-Qalam', 69 => 'Al-Haqqah', 70 => 'Al-Ma\'arij',
            71 => 'Nuh', 72 => 'Al-Jinn', 73 => 'Al-Muzzammil', 74 => 'Al-Muddatstsir', 75 => 'Al-Qiyamah',
            76 => 'Al-Insan', 77 => 'Al-Mursalat', 78 => 'An-Naba\'', 79 => 'An-Nazi\'at', 80 => '\'Abasa',
            81 => 'At-Takwir', 82 => 'Al-Infithar', 83 => 'Al-Muthaffifin', 84 => 'Al-Insyiqaq', 85 => 'Al-Buruj',
            86 => 'Ath-Thariq', 87 => 'Al-A\'la', 88 => 'Al-Ghasyiyah', 89 => 'Al-Fajr', 90 => 'Al-Balad',
            91 => 'Asy-Syams', 92 => 'Al-Lail', 93 => 'Adh-Dhuha', 94 => 'Al-Insyirah', 95 => 'At-Tin',
            96 => 'Al-\'Alaq', 97 => 'Al-Qadr', 98 => 'Al-Bayyinah', 99 => 'Az-Zalzalah', 100 => 'Al-\'Adiyat',
            101 => 'Al-Qari\'ah', 102 => 'At-Takatsur', 103 => 'Al-\'Ashr', 104 => 'Al-Humazah', 105 => 'Al-Fil',
            106 => 'Quraisy', 107 => 'Al-Ma\'un', 108 => 'Al-Kautsar', 109 => 'Al-Kafirun', 110 => 'An-Nashr',
            111 => 'Al-Lahab', 112 => 'Al-Ikhlash', 113 => 'Al-Falaq', 114 => 'An-Nas'
        ];
    }
}
