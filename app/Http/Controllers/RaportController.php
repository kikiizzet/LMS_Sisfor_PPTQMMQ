<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Raport;
use App\Models\Musyrif;
use App\Models\AkhlakPenilaian;
use App\Models\Santri;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;

class RaportController extends Controller
{
    // 1. Halaman Statistik Utama
    public function dashboard()
    {
        // 1. DATA MASTER SANTRI AKTIF (50 Santri)
        $santriMaster = \App\Models\Santri::where('status', 'Aktif')->with('kelas')->orderBy('nama_lengkap')->get();
        $totalSantriGlobal = $santriMaster->count();

        // 2. DATA KMI & TAHFIDZ
        $totalKmi = \App\Models\RaportKmi::count();
        $riwayatKmi = \App\Models\RaportKmi::latest()->take(5)->get();
        $totalSantriTahfidz = \App\Models\TahfidzProgress::distinct('santri_id')->count('santri_id');
        if ($totalSantriTahfidz === 0) {
            $totalSantriTahfidz = Raport::select('nama_santri')->distinct()->count();
        }

        // Map KMI by no_induk
        $kmiMap = \App\Models\RaportKmi::all()->keyBy('no_induk');

        // Map Tahfidz Progress by santri_id
        $tahfidzMap = \App\Models\TahfidzProgress::where('nilai_rata_rata', '>', 0)
            ->groupBy('santri_id')
            ->selectRaw('santri_id, AVG(nilai_rata_rata) as rata_tahfidz')
            ->pluck('rata_tahfidz', 'santri_id')
            ->toArray();

        // Legacy Raport Tahfidz
        $tahfidzLegacy = Raport::latest()->get();
        $normalize = function($name) { return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name)); };
        $legacyMap = [];
        foreach ($tahfidzLegacy as $t) {
            $key = $normalize($t->nama_santri);
            if (!isset($legacyMap[$key])) {
                $legacyMap[$key] = ($t->adab + $t->kelancaran + $t->tajwid + $t->fashahah) / 4;
            }
        }

        $rekap = [];
        foreach ($santriMaster as $s) {
            // Nilai KMI
            $rk = 0;
            $kmi = $kmiMap->get($s->no_induk);
            if ($kmi && !empty($kmi->nilai_mapel) && is_array($kmi->nilai_mapel)) {
                $totalVal = 0; $countM = 0;
                foreach ($kmi->nilai_mapel as $m) {
                    if (isset($m['p_a']) && is_numeric($m['p_a']) && $m['p_a'] > 0) {
                        $totalVal += (float)$m['p_a'];
                        $countM++;
                    }
                }
                $rk = $countM > 0 ? $totalVal / $countM : 0;
            }

            // Nilai Tahfidz
            $rt = 0;
            if (isset($tahfidzMap[$s->id])) {
                $rt = (float)$tahfidzMap[$s->id];
            } else {
                $key = $normalize($s->nama_lengkap);
                if (isset($legacyMap[$key])) {
                    $rt = (float)$legacyMap[$key];
                }
            }

            $total = 0;
            if ($rt > 0 && $rk > 0) {
                $total = round(($rt + $rk) / 2, 2);
            } elseif ($rt > 0 || $rk > 0) {
                $total = round(max($rt, $rk), 2);
            }

            $predikat = 'Belum Diinput';
            if ($total >= 90) {
                $predikat = 'Mumtaz';
            } elseif ($total >= 80) {
                $predikat = 'Jayyid Jiddan';
            } elseif ($total >= 70) {
                $predikat = 'Jayyid';
            } elseif ($total > 0) {
                $predikat = 'Maqbul';
            }

            $rekap[] = (object) [
                'id' => $s->id,
                'nama' => $s->nama_lengkap,
                'no_induk' => $s->no_induk,
                'kelas' => $s->kelas->nama_kelas ?? '-',
                'rk' => round($rk, 2),
                'rt' => round($rt, 2),
                'total' => $total,
                'predikat' => $predikat,
            ];
        }

        $rekap = collect($rekap);

        // Top 5 hanya santri yang sudah punya nilai > 0
        $topFiveGlobal = $rekap->where('total', '>', 0)->sortByDesc('total')->take(5);

        // Predikat Counts
        $mumtaz       = $rekap->where('predikat', 'Mumtaz')->count();
        $jayyidJiddan = $rekap->where('predikat', 'Jayyid Jiddan')->count();
        $jayyid       = $rekap->where('predikat', 'Jayyid')->count();
        $maqbul       = $rekap->where('predikat', 'Maqbul')->count(); // Hanya yang ada nilai (> 0 dan < 70)
        $belumDinilai = $rekap->where('predikat', 'Belum Diinput')->count(); // Nilai 0 / belum diinput
        $sudahDinilai = $totalSantriGlobal - $belumDinilai;

        $riwayat = Raport::latest()->take(5)->get();
        $totalMusyrif = \App\Models\Guru::where('is_active', true)->count();

        return view('dashboard', compact(
            'totalSantriTahfidz',
            'totalSantriGlobal',
            'totalMusyrif', 
            'totalKmi',
            'riwayatKmi',
            'mumtaz', 
            'jayyidJiddan', 
            'jayyid', 
            'maqbul', 
            'belumDinilai',
            'sudahDinilai',
            'topFiveGlobal',
            'riwayat',
            'rekap'
        ));
    }

    // 2. Halaman Form Input Nilai
    public function index()
    {
        [$musyrif_list, $santri_db_list, $assignments] = $this->getTahfidzAssignments();
        $santriByMusyrif = $assignments->map(function ($students) {
            return $students->map(function ($student) {
                return [
                    'id' => $student->id,
                    'name' => $student->nama_lengkap,
                    'class' => $student->kelas->nama_kelas ?? '-',
                ];
            })->values();
        });

        // Mengambil daftar santri unik beserta musyrif & skor terakhirnya
        $santri_list = Raport::select('nama_santri', 'musyrif', 'adab', 'kelancaran', 'tajwid', 'fashahah', 'catatan')
                             ->latest()
                             ->get()
                             ->unique('nama_santri');

        // Pastikan return view mengarah ke file yang benar (input.blade.php)
        return view('input', compact('musyrif_list', 'santri_list', 'santri_db_list', 'santriByMusyrif'));
    }

    // 3. Halaman Tabel Daftar Santri
    public function list()
    {
        $data_rapor = Raport::oldest()->get();
        // REVISI: Pastikan memanggil file 'daftar' (bukan 'input')
        return view('daftar', compact('data_rapor'));
    }

    public function store(Request $request)
    {
        [$musyrifList, $santriList, $assignments] = $this->getTahfidzAssignments();
        $rules = [
            'santri' => 'required|array',
            'santri.*' => 'required|array',
            'santri.*.santri_id' => 'nullable|integer|exists:santris,id',
            'santri.*.guru_id' => 'nullable|integer|exists:gurus,id',
            'santri.*.catatan' => 'nullable|string',
            'santri.*.adab' => 'nullable|numeric|between:1,100',
            'santri.*.kelancaran' => 'nullable|numeric|between:1,100',
            'santri.*.tajwid' => 'nullable|numeric|between:1,100',
            'santri.*.fashahah' => 'nullable|numeric|between:1,100',
        ];

        foreach ($request->input('santri', []) as $index => $data) {
            if (!is_array($data)) {
                continue;
            }
            if (filled($data['santri_id'] ?? null)) {
                $rules["santri.$index.guru_id"] = 'required|integer|exists:gurus,id';
                foreach (['adab', 'kelancaran', 'tajwid', 'fashahah'] as $field) {
                    $rules["santri.$index.$field"] = 'required|numeric|between:1,100';
                }
            }
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request, $assignments) {
            $selectedStudents = [];

            foreach ($request->input('santri', []) as $index => $data) {
                if (!is_array($data)) {
                    continue;
                }
                $studentId = $data['santri_id'] ?? null;
                if (!filled($studentId)) {
                    continue;
                }

                $teacherId = $data['guru_id'] ?? null;
                if (!$teacherId || !$assignments->get($teacherId, collect())->contains('id', (int) $studentId)) {
                    $validator->errors()->add("santri.$index.santri_id", 'Santri tidak termasuk kelompok ustadz pengampu yang dipilih.');
                }

                if (isset($selectedStudents[$studentId])) {
                    $validator->errors()->add("santri.$index.santri_id", 'Santri yang sama tidak boleh dipilih lebih dari satu kali.');
                }
                $selectedStudents[$studentId] = true;
            }
        });
        $validated = $validator->validate();

        $teacherById = $musyrifList->keyBy('id');
        $studentById = $santriList->keyBy('id');
        $savedCount = 0;
        foreach ($validated['santri'] as $data) {
            if (!filled($data['santri_id'] ?? null)) {
                continue;
            }

            $student = $studentById->get($data['santri_id']);
            $teacher = $teacherById->get($data['guru_id']);

            Raport::create([
                'nama_santri' => $student->nama_lengkap,
                'musyrif' => $teacher->nama,
                'adab' => $data['adab'],
                'kelancaran' => $data['kelancaran'],
                'tajwid' => $data['tajwid'],
                'fashahah' => $data['fashahah'],
                'catatan' => $data['catatan'] ?? '-',
            ]);
            $savedCount++;
        }
        return redirect('/daftar')->with('success', "Berhasil menyimpan $savedCount data.");
    }

    public function edit($id)
    {
        $santri = Raport::findOrFail($id);
        $gurus = \App\Models\Guru::where('is_active', true)->orderBy('nama')->get();
        return view('edit', compact('santri', 'gurus'));
    }

    public function update(Request $request, $id)
    {
        $santri = Raport::findOrFail($id);
        $validated = $request->validate([
            'nama_santri' => 'required|string|max:255',
            'musyrif' => 'required|string|max:255',
            'adab' => 'required|numeric|between:1,100',
            'kelancaran' => 'required|numeric|between:1,100',
            'tajwid' => 'required|numeric|between:1,100',
            'fashahah' => 'required|numeric|between:1,100',
        ]);
        $santri->update($validated);
        return redirect('/daftar')->with('success', 'Data berhasil diperbarui!');
    }

    private function getTahfidzAssignments()
    {
        $teachers = \App\Models\Guru::where('is_active', true)->orderBy('nama')->get();
        $students = Santri::where('status', 'Aktif')
            ->with('kelas')
            ->orderBy('nama_lengkap')
            ->get();
        $assignments = $teachers->mapWithKeys(function ($teacher) {
            return [$teacher->id => collect()];
        });

        foreach ($students as $student) {
            if ($assignments->has($student->guru_id)) {
                $assignments->get($student->guru_id)->push($student);
            }
        }

        return [$teachers, $students, $assignments];
    }

    public function destroy($id)
    {
        $santri = Raport::findOrFail($id);
        $santri->delete();
        return redirect('/daftar')->with('success', 'Data berhasil dihapus.');
    }

    public function truncate()
    {
        Raport::truncate();
        return redirect('/daftar')->with('success', 'Seluruh data berhasil dikosongkan.');
    }

    public function cetak($id)
    {
        $rapor = Raport::findOrFail($id);
        $guru = \App\Models\Guru::findByName($rapor->musyrif);
        return view('cetak', compact('rapor', 'guru'));
    }

    public function cetakSemua(Request $request)
    {
        $kategori = $request->query('kategori', 'rata_rata');

        $query = Raport::select('*')
            ->selectRaw('(adab + kelancaran + tajwid + fashahah) / 4 as rata_rata');

        if (in_array($kategori, ['adab', 'tajwid', 'kelancaran', 'fashahah'])) {
            $query->orderBy($kategori, 'desc');
        } else {
            $query->orderBy('rata_rata', 'desc');
        }

        $data_rapor = $query->get();

        $pdf = Pdf::loadView('pdf_rekap', compact('data_rapor', 'kategori'))
                  ->setPaper('a4', 'landscape');

        return $pdf->stream("Rekap-Nilai-$kategori.pdf");
    }
    
    public function rekapitulasi()
    {
        // 1. Get all Tahfidz and KMI data
        $tahfidzRaw = Raport::select('nama_santri', 'adab', 'kelancaran', 'tajwid', 'fashahah', 'musyrif')->latest()->get();
        $kmiRaw = \App\Models\RaportKmi::all();

        // Ambil data akhlak per santri (semua waktu, nilai rata-rata)
        $akhlakRaw = \App\Models\AkhlakPenilaian::select('santri_id')
            ->selectRaw('AVG(nilai_angka) as rata_nilai_angka')
            ->groupBy('santri_id')
            ->get()
            ->keyBy('santri_id');

        // Helper function to normalize name for comparison
        $normalize = function($name) {
            return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
        };

        // Fungsi normalisasi SAW akhlak (skala 0-100 → 0-1)
        $normalisasiAkhlak = function($nilaiAngka) {
            // Nilai fuzzy crisp berdasarkan predikat
            if ($nilaiAngka >= 90) $fuzzy = 95.0;
            elseif ($nilaiAngka >= 80) $fuzzy = 85.0;
            elseif ($nilaiAngka >= 75) $fuzzy = 77.5;
            elseif ($nilaiAngka > 0)  $fuzzy = 65.0;
            else $fuzzy = 0;
            // Normalisasi SAW: nilai / max_value (max = 95)
            return $fuzzy > 0 ? round($fuzzy / 95.0, 4) : 0;
        };

        $studentMap = [];

        // 2. Process Tahfidz
        foreach ($tahfidzRaw as $t) {
            $key = $normalize($t->nama_santri);
            if (!isset($studentMap[$key])) {
                $studentMap[$key] = [
                    'nama_santri' => $t->nama_santri,
                    'musyrif' => $t->musyrif,
                    'rata_tahfidz' => ($t->adab + $t->kelancaran + $t->tajwid + $t->fashahah) / 4,
                    'rata_kmi' => 0,
                    'rata_akhlak' => 0,
                    'nilai_akhlak_fuzzy' => 0,
                    'has_tahfidz' => true,
                    'has_kmi' => false,
                    'has_akhlak' => false,
                ];
            }
        }

        // 3. Process KMI
        foreach ($kmiRaw as $k) {
            $key = $normalize($k->nama_santri);

            // Cari data akhlak berdasarkan santri_id dari tabel santris (match by no_induk)
            $santri = \App\Models\Santri::where('no_induk', $k->no_induk)->first();
            $rataAkhlak = 0;
            $nilaiFuzzyNorm = 0;
            $hasAkhlak = false;
            if ($santri && isset($akhlakRaw[$santri->id])) {
                $rataAkhlak = round($akhlakRaw[$santri->id]->rata_nilai_angka, 2);
                $nilaiFuzzyNorm = $normalisasiAkhlak($rataAkhlak);
                $hasAkhlak = true;
            }

            // Calculate KMI average (using p_a for Pengetahuan)
            $rataKmi = 0;
            if (!empty($k->nilai_mapel) && is_array($k->nilai_mapel)) {
                $totalNilai = 0;
                $countMapel = 0;
                foreach ($k->nilai_mapel as $m) {
                    if (isset($m['p_a']) && is_numeric($m['p_a'])) {
                        $totalNilai += $m['p_a'];
                        $countMapel++;
                    }
                }
                $rataKmi = $countMapel > 0 ? $totalNilai / $countMapel : 0;
            }

            if (isset($studentMap[$key])) {
                $studentMap[$key]['rata_kmi'] = $rataKmi;
                $studentMap[$key]['has_kmi'] = true;
                if ($hasAkhlak) {
                    $studentMap[$key]['rata_akhlak'] = $rataAkhlak;
                    $studentMap[$key]['nilai_akhlak_fuzzy'] = $nilaiFuzzyNorm;
                    $studentMap[$key]['has_akhlak'] = true;
                }
            } else {
                $studentMap[$key] = [
                    'nama_santri' => $k->nama_santri,
                    'musyrif' => '-',
                    'rata_tahfidz' => 0,
                    'rata_kmi' => $rataKmi,
                    'rata_akhlak' => $rataAkhlak,
                    'nilai_akhlak_fuzzy' => $nilaiFuzzyNorm,
                    'has_tahfidz' => false,
                    'has_kmi' => true,
                    'has_akhlak' => $hasAkhlak,
                ];
            }
        }

        // 4. Final collection and calculations
        $rekap = collect($studentMap)->map(function ($item) {
            $rt = $item['rata_tahfidz'];
            $rk = $item['rata_kmi'];

            if ($rt > 0 && $rk > 0) {
                $totalRata = ($rt + $rk) / 2;
            } else {
                $totalRata = max($rt, $rk);
            }

            return (object) array_merge($item, ['total_rata' => $totalRata]);
        })->sortByDesc('total_rata');

        return view('rekapitulasi', compact('rekap'));
    }
}