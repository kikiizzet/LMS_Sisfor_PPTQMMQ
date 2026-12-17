<?php

namespace App\Http\Controllers;

use App\Models\RaportKmi;
use App\Models\Presensi;
use App\Models\AkhlakPenilaian;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class RaportKmiController extends Controller
{
    public function index()
    {
        $raport_kmis = RaportKmi::orderBy('id', 'asc')->get();
        return view('daftarkmi', compact('raport_kmis'));
    }

    public function create()
    {
        $kelas_list = \App\Models\Kelas::all();
        $ekskul_list = \App\Models\Ekstrakurikuler::where('is_active', true)->get();
        $guru_list = \App\Models\Guru::where('is_active', true)->get();
        $santri_db_list = \App\Models\Santri::where('status', 'Aktif')->orderBy('nama_lengkap')->get();
        return view('inputkmi', compact('kelas_list', 'ekskul_list', 'guru_list', 'santri_db_list'));
    }

    public function grid()
    {
        $raport_kmis = RaportKmi::orderBy('id', 'asc')->get();
        $santri_db_list = \App\Models\Santri::where('status', 'Aktif')->orderBy('nama_lengkap')->get();
        $kelas_list = \App\Models\Kelas::all();
        $mapels = [
            'nahwu', 'mutholaah', 'shorof', 'mahfudzat', 'reading', 'dictation', 
            'mufrodzat', 'vocabularies', 'akhlak_lil_banin', 'durusuttafsir', 
            'ushul_fiqh', 'arbain_nawawi', 'bahasa_inggris', 'bahasa_arab', 'praktik_ibadah'
        ];
        return view('gridkmi', compact('raport_kmis', 'santri_db_list', 'kelas_list', 'mapels'));
    }

    public function store(Request $request)
    {
        $this->validateScoreInputs($request);
        RaportKmi::create($request->all());
        return redirect()->route('raport-kmi.index')->with('success', 'Raport KMI berhasil ditambahkan.');
    }

    public function storeAjax(Request $request)
    {
        $request->validate([
            'santri_id' => 'required|exists:santris,id',
            'kelas' => 'required',
            'semester' => 'required',
            'tahun_pelajaran' => 'required'
        ]);

        // Get santri data from database
        $santri = \App\Models\Santri::findOrFail($request->santri_id);
        
        // Ambil default wali kelas & kepala madrasah dari record terakhir agar tidak error DB
        $lastRecord = RaportKmi::latest()->first();
        $wali = $lastRecord ? $lastRecord->wali_kelas_nama : 'Belum Diisi';
        $kepala = $lastRecord ? $lastRecord->kepala_madrasah_nama : 'H. Muhammad Ulil Albab, S.H.I';

        // Hitung total ketidakhadiran dari presensi secara real-time
        $sakit = \App\Models\Presensi::where('santri_id', $santri->id)->where('status', 'Sakit')->count();
        $izin = \App\Models\Presensi::where('santri_id', $santri->id)->where('status', 'Izin')->count();
        $ghoib = \App\Models\Presensi::where('santri_id', $santri->id)->where('status', 'Alfa')->count();

        $raport = RaportKmi::create([
            'nama_santri' => $santri->nama_lengkap,
            'no_induk' => $santri->no_induk,
            'kelas' => $request->kelas,
            'semester' => $request->semester,
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'sakit' => $sakit,
            'izin' => $izin,
            'ghoib' => $ghoib,
            'nilai_mapel' => [],
            'ekstrakurikuler' => [],
            'wali_kelas_nama' => $wali,
            'kepala_madrasah_nama' => $kepala
        ]);

        return response()->json([
            'success' => true,
            'raport' => $raport
        ]);
    }

    public function edit($id)
    {
        $raport = RaportKmi::findOrFail($id);
        $kelas_list = \App\Models\Kelas::all();
        $ekskul_list = \App\Models\Ekstrakurikuler::where('is_active', true)->get();
        $guru_list = \App\Models\Guru::where('is_active', true)->get();
        $santri_db_list = \App\Models\Santri::where('status', 'Aktif')->orderBy('nama_lengkap')->get();
        return view('editkmi', compact('raport', 'kelas_list', 'ekskul_list', 'guru_list', 'santri_db_list'));
    }

    public function update(Request $request, $id)
    {
        $raport = RaportKmi::findOrFail($id);
        $this->validateScoreInputs($request);
        $raport->update($request->all());
        return redirect()->route('raport-kmi.index')->with('success', 'Raport KMI berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $raport = RaportKmi::findOrFail($id);
        $raport->delete();
        return redirect()->route('raport-kmi.index')->with('success', 'Raport KMI berhasil dihapus.');
    }

    public function cetak($id)
    {
        $raport = RaportKmi::findOrFail($id);
        $guru = \App\Models\Guru::where('nama', $raport->wali_kelas_nama)->first();
        // Menyiapkan PDF dengan paper A4 Portrait (sesuai gambar yang memanjang ke bawah)
        $pdf = Pdf::loadView('cetakkmi', compact('raport', 'guru'))
                  ->setPaper('a4', 'portrait');

        return $pdf->stream("Raport-KMI-{$raport->nama_santri}.pdf");
    }

    public function downloadTemplate()
    {
        $columns = [
            'nama_santri', 'no_induk', 'kelas', 'semester', 'tahun_pelajaran', 'tempat_tanggal_cetak',
            'wali_kelas_nama', 'kepala_madrasah_nama', 'mental_moral', 'mental_kedisiplinan', 
            'mental_kerajinan', 'mental_kebersihan', 'sakit', 'izin', 'ghoib', 'catatan_wali_kelas'
        ];

        $mapels = [
            'nahwu', 'mutholaah', 'shorof', 'mahfudzat', 'reading', 'dictation', 
            'mufrodzat', 'vocabularies', 'akhlak_lil_banin', 'durusuttafsir', 
            'ushul_fiqh', 'arbain_nawawi', 'bahasa_inggris', 'bahasa_arab', 'praktik_ibadah'
        ];

        foreach ($mapels as $m) {
            $columns[] = "{$m}_kkm";
            $columns[] = "{$m}_p";
            $columns[] = "{$m}_k";
            $columns[] = "{$m}_s";
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        $xml .= ' <Styles>' . "\n";
        $xml .= '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Bottom"/><Borders/><Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/><Interior/><NumberFormat/><Protection/></Style>' . "\n";
        $xml .= '  <Style ss:ID="sHeader"><Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/><Interior ss:Color="#4472C4" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>' . "\n";
        $xml .= '  <Style ss:ID="sCell"><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders></Style>' . "\n";
        $xml .= ' </Styles>' . "\n";
        $xml .= ' <Worksheet ss:Name="Template Raport KMI">' . "\n";
        $xml .= '  <Table>' . "\n";
        
        // Header Row
        $xml .= '   <Row ss:Height="20">' . "\n";
        foreach ($columns as $col) {
            $xml .= '    <Cell ss:StyleID="sHeader"><Data ss:Type="String">' . $col . '</Data></Cell>' . "\n";
        }
        $xml .= '   </Row>' . "\n";

        // Example Empty Rows with Borders
        for ($i = 0; $i < 5; $i++) {
            $xml .= '   <Row>' . "\n";
            foreach ($columns as $col) {
                $xml .= '    <Cell ss:StyleID="sCell"><Data ss:Type="String"></Data></Cell>' . "\n";
            }
            $xml .= '   </Row>' . "\n";
        }

        $xml .= '  </Table>' . "\n";
        $xml .= ' </Worksheet>' . "\n";
        $xml .= '</Workbook>' . "\n";

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename=template_raport_kmi.xls',
        ]);
    }

    /**
     * Parse one XML Row dari XML Spreadsheet 2003, menangani ss:Index attribute
     * supaya cell kosong yang hilang dari XML tetap menghasilkan indeks yang benar.
     */
    private function parseXmlRow($xmlRow, int $totalCols): array
    {
        $row = array_fill(0, $totalCols, '');
        $col = 0; // 0-based pointer

        foreach ($xmlRow->Cell as $cell) {
            // ss:Index (1-based) melompat jika ada cell kosong yang tidak dirender
            $ssIndex = (string)$cell->attributes('urn:schemas-microsoft-com:office:spreadsheet')->Index;
            if ($ssIndex !== '') {
                $col = (int)$ssIndex - 1; // konversi ke 0-based
            }

            if ($col < $totalCols) {
                $row[$col] = (string)$cell->Data;
            }
            $col++;
        }

        return $row;
    }

    public function previewImport(Request $request)
    {
        $request->validate(['file_csv' => 'required']);

        $filePath = $request->file('file_csv')->getRealPath();
        $fileExtension = strtolower($request->file('file_csv')->getClientOriginalExtension());
        
        // Store file temporarily for later import
        $tempPath = $request->file('file_csv')->store('temp_imports');

        $names = [];

        if (in_array($fileExtension, ['xml', 'xls'])) {
            $content = file_get_contents($filePath);
            $xml = simplexml_load_string($content);
            if ($xml !== false) {
                $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
                $xmlRows = $xml->xpath('//ss:Worksheet/ss:Table/ss:Row');

                if (isset($xmlRows[0])) {
                    // Baca header dengan cara biasa (header baris tidak ada cell kosong)
                    $header = [];
                    foreach ($xmlRows[0]->Cell as $cell) {
                        $header[] = (string)$cell->Data;
                    }
                    $headerIdx = array_search('nama_santri', $header);
                    $totalCols = count($header);

                    for ($i = 1; $i < count($xmlRows); $i++) {
                        $rowData = $this->parseXmlRow($xmlRows[$i], $totalCols);
                        $val = ($headerIdx !== false && isset($rowData[$headerIdx])) ? $rowData[$headerIdx] : '';
                        if (!empty(trim($val))) $names[] = trim($val);
                    }
                }
            }
        } else {
            $fileHandle = fopen($filePath, 'r');
            $firstLine = fgets($fileHandle);
            fclose($fileHandle);
            $delimiter = (strpos($firstLine, ';') !== false) ? ';' : ',';

            $file = fopen($filePath, 'r');
            $header = fgetcsv($file, 0, $delimiter);
            if (isset($header[0])) $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);

            $headerIdx = array_search('nama_santri', $header);
            while ($row = fgetcsv($file, 0, $delimiter)) {
                $val = ($headerIdx !== false && isset($row[$headerIdx])) ? $row[$headerIdx] : '';
                if (!empty($val)) $names[] = $val;
            }
            fclose($file);
        }

        return response()->json([
            'names' => $names,
            'count' => count($names),
            'temp_path' => $tempPath,
            'original_extension' => $fileExtension,
        ]);
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'temp_path' => 'required|string'
        ]);

        $tempPath = $request->input('temp_path');
        $fileExtension = strtolower($request->input('file_extension', 'xml'));
        
        // Resolve absolute path using Storage facade to handle cross-platform and disk root differences
        if (!Storage::disk('local')->exists($tempPath)) {
            Log::error("Import Excel: File tidak ditemukan di storage.", ['path' => $tempPath]);
            return redirect()->route('raport-kmi.index')->with('error', 'File sementara tidak ditemukan. Silakan upload ulang.');
        }

        $filePath = Storage::disk('local')->path($tempPath);
        Log::info("Import Excel: Memulai proses import dari file.", ['path' => $filePath, 'ext' => $fileExtension]);

        $header = [];
        $rows = [];

        if (in_array(strtolower($fileExtension), ['xml', 'xls'])) {
            // Handle XML Spreadsheet 2003
            $content = file_get_contents($filePath);
            $xml = simplexml_load_string($content);
            if ($xml === false) {
                // Try fallback if XML load fails
                return redirect()->back()->with('error', 'Gagal membaca file Excel (XML). Pastikan format benar.');
            }

            // Register namespace
            $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            $xmlRows = $xml->xpath('//ss:Worksheet/ss:Table/ss:Row');

            if (isset($xmlRows[0])) {
                foreach ($xmlRows[0]->Cell as $cell) {
                    $header[] = (string)$cell->Data;
                }
                $totalCols = count($header);
                
                for ($i = 1; $i < count($xmlRows); $i++) {
                    // Gunakan parseXmlRow agar ss:Index ditangani dengan benar
                    $rowData = $this->parseXmlRow($xmlRows[$i], $totalCols);
                    if (!empty(array_filter($rowData))) {
                        $rows[] = $rowData;
                    }
                }
            }
        } else {
            // Handle CSV
            $fileHandle = fopen($filePath, 'r');
            $firstLine = fgets($fileHandle);
            fclose($fileHandle);
            $delimiter = (strpos($firstLine, ';') !== false) ? ';' : ',';

            $file = fopen($filePath, 'r');
            $header = fgetcsv($file, 0, $delimiter);
            
            if (isset($header[0])) {
                $header[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $header[0]);
            }

            while ($row = fgetcsv($file, 0, $delimiter)) {
                $rows[] = $row;
            }
            fclose($file);
        }

        $mapels = [
            'nahwu', 'mutholaah', 'shorof', 'mahfudzat', 'reading', 'dictation',
            'mufrodzat', 'vocabularies', 'akhlak_lil_banin', 'durusuttafsir',
            'ushul_fiqh', 'arbain_nawawi', 'bahasa_inggris', 'bahasa_arab', 'praktik_ibadah'
        ];

        foreach ($rows as $index => $row) {
            // Ensure $row has enough columns to match $header
            if (count($header) > count($row)) {
                $row = array_pad($row, count($header), '');
            }
            $data = array_combine($header, array_slice($row, 0, count($header)));

            foreach ($mapels as $mapel) {
                foreach (['p', 'k', 's'] as $component) {
                    $value = trim((string) ($data["{$mapel}_{$component}"] ?? ''));
                    if ($value !== '' && (!is_numeric($value) || (float) $value < 1 || (float) $value > 100)) {
                        return redirect()->route('raport-kmi.index')->with(
                            'error',
                            "Nilai {$mapel} pada baris " . ($index + 2) . ' harus berada di antara 1 dan 100.'
                        );
                    }
                }

                $kkm = trim((string) ($data["{$mapel}_kkm"] ?? ''));
                if ($kkm !== '' && (!is_numeric($kkm) || (float) $kkm < 1 || (float) $kkm > 100)) {
                    return redirect()->route('raport-kmi.index')->with(
                        'error',
                        "KKM {$mapel} pada baris " . ($index + 2) . ' harus berada di antara 1 dan 100.'
                    );
                }
            }
        }

        $count = 0;
        Log::info("Import Excel: Ditemukan " . count($rows) . " baris data untuk diproses.");

        foreach ($rows as $index => $row) {
            if (count($header) > count($row)) {
                $row = array_pad($row, count($header), '');
            }
            $data = array_combine($header, array_slice($row, 0, count($header)));

            // Log baris yang diproses (terutama nama santri) untuk memudahkan debugging
            $nama = $data['nama_santri'] ?? 'TANPA NAMA';
            Log::info("Import Excel: Memproses baris #" . ($index + 1), ['nama' => $nama]);

            $raportData = [
                'nama_santri' => $nama,
                'no_induk' => $data['no_induk'] ?? '',
                'kelas' => $data['kelas'] ?? '',
                'semester' => !empty(trim($data['semester'] ?? '')) ? $data['semester'] : 'Ganjil',
                'tahun_pelajaran' => !empty(trim($data['tahun_pelajaran'] ?? '')) ? $data['tahun_pelajaran'] : '2023/2024',
                'tempat_tanggal_cetak' => $data['tempat_tanggal_cetak'] ?? '',
                'wali_kelas_nama' => $data['wali_kelas_nama'] ?? '',
                'kepala_madrasah_nama' => $data['kepala_madrasah_nama'] ?? '',
                'mental_moral' => !empty(trim($data['mental_moral'] ?? '')) ? $data['mental_moral'] : 'A',
                'mental_kedisiplinan' => !empty(trim($data['mental_kedisiplinan'] ?? '')) ? $data['mental_kedisiplinan'] : 'A',
                'mental_kerajinan' => !empty(trim($data['mental_kerajinan'] ?? '')) ? $data['mental_kerajinan'] : 'A',
                'mental_kebersihan' => !empty(trim($data['mental_kebersihan'] ?? '')) ? $data['mental_kebersihan'] : 'A',
                'sakit' => (int)($data['sakit'] ?? 0),
                'izin' => (int)($data['izin'] ?? 0),
                'ghoib' => (int)($data['ghoib'] ?? 0),
                'catatan_wali_kelas' => $data['catatan_wali_kelas'] ?? '',
                'nilai_mapel' => [],
                'ekstrakurikuler' => []
            ];

            foreach ($mapels as $m) {
                $nilai = [];
                foreach (['p', 'k', 's'] as $component) {
                    $rawValue = trim((string) ($data["{$m}_{$component}"] ?? ''));
                    $nilai[$component] = $rawValue === '' ? null : (float) $rawValue;
                }

                $rawKkm = trim((string) ($data["{$m}_kkm"] ?? ''));
                $p = $nilai['p'];
                $kkm = $rawKkm === '' ? 65 : (int) $rawKkm;
                $raportData['nilai_mapel'][$m] = [
                    'kkm' => $kkm,
                    'p_a' => $p,
                    'p_h' => $this->terbilang($p),
                    'k_a' => $nilai['k'],
                    'k_h' => $this->terbilang($nilai['k']),
                    's_a' => $nilai['s'],
                    's_h' => $this->terbilang($nilai['s']),
                    'ketercapaian' => $p === null ? '' : ($p >= $kkm ? 'Melampaui Kompetensi' : 'Perlu Bimbingan')
                ];
            }

            RaportKmi::create($raportData);
            $count++;
        }

        return redirect()->route('raport-kmi.index')->with('success', "Berhasil mengimport $count data raport KMI.");
    }

    private function terbilang($n) {
        if ($n === "" || $n === null) return "";
        $labels = ["Nol", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
        $result = "";
        
        $n = (int)$n;
        if ($n < 12) $result = $labels[$n];
        elseif ($n < 20) $result = $this->terbilang($n - 10) . " Belas";
        elseif ($n < 100) $result = $this->terbilang(floor($n / 10)) . " Puluh " . ($n % 10 !== 0 ? $this->terbilang($n % 10) : "");
        elseif ($n === 100) $result = "Seratus";
        
        return trim($result);
    }

    public function updateScoreAjax(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:raport_kmis,id',
            'mapel' => 'required',
            'type' => 'required|in:p_a,k_a,s_a',
            'value' => 'nullable|numeric|between:1,100'
        ]);

        $raport = RaportKmi::findOrFail($request->id);
        $mapel = $request->mapel;
        $type = $request->type;
        $value = $request->value;

        $nilai_mapel = $raport->nilai_mapel;
        
        if (!isset($nilai_mapel[$mapel])) {
            $nilai_mapel[$mapel] = [
                'kkm' => 65,
                'p_a' => null, 'p_h' => '',
                'k_a' => null, 'k_h' => '',
                's_a' => null, 's_h' => '',
                'ketercapaian' => ''
            ];
        }

        // Update nilai angka
        $nilai_mapel[$mapel][$type] = $value;
        
        // Update terbilang (huruf) otomatis
        $type_huruf = str_replace('_a', '_h', $type);
        $nilai_mapel[$mapel][$type_huruf] = $this->terbilang($value);

        // Update ketercapaian jika yang diupdate adalah Pengetahuan (p_a)
        if ($type === 'p_a') {
            if ($value === null) {
                $nilai_mapel[$mapel]['ketercapaian'] = '';
            } else {
                $kkm = $nilai_mapel[$mapel]['kkm'] ?? 65;
                $nilai_mapel[$mapel]['ketercapaian'] = (int)$value >= (int)$kkm ? 'Melampaui Kompetensi' : 'Perlu Bimbingan';
            }
        }

        $raport->nilai_mapel = $nilai_mapel;
        $raport->save();

        return response()->json([
            'success' => true,
            'message' => 'Nilai berhasil diperbarui',
            'new_huruf' => $nilai_mapel[$mapel][$type_huruf],
            'ketercapaian' => $nilai_mapel[$mapel]['ketercapaian'] ?? ''
        ]);
    }

    private function validateScoreInputs(Request $request): void
    {
        $request->validate([
            'nilai_mapel' => 'nullable|array',
            'nilai_mapel.*.kkm' => 'nullable|numeric|between:1,100',
            'nilai_mapel.*.p_a' => 'nullable|numeric|between:1,100',
            'nilai_mapel.*.k_a' => 'nullable|numeric|between:1,100',
            'nilai_mapel.*.s_a' => 'nullable|numeric|between:1,100',
            'ekstrakurikuler.*.nilai' => 'nullable|numeric|between:1,100',
        ]);
    }

    public function updateDetailAjax(Request $request)
    {
        $raport = RaportKmi::findOrFail($request->id);
        
        // Handle Ekskul String to Array of Objects
        $ekskul = [];
        if ($request->has('ekstrakurikuler') && !empty($request->ekstrakurikuler)) {
            $parts = explode(',', $request->ekstrakurikuler);
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part)) continue;
                
                if (strpos($part, ':') !== false) {
                    list($nama, $nilai) = explode(':', $part, 2);
                    $nilaiClean = trim($nilai);
                    if ($nilaiClean !== '' && (!is_numeric($nilaiClean) || (float) $nilaiClean < 1 || (float) $nilaiClean > 100)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'ekstrakurikuler' => 'Nilai ekstrakurikuler harus berada di antara 1 dan 100.'
                        ]);
                    }
                    $ekskul[] = [
                        'nama' => trim($nama),
                        'nilai' => $nilaiClean !== '' ? (int)$nilaiClean : null
                    ];
                } else {
                    $ekskul[] = [
                        'nama' => $part,
                        'nilai' => null
                    ];
                }
            }
        }

        $raport->update([
            'sakit' => $request->sakit ?? 0,
            'izin' => $request->izin ?? 0,
            'ghoib' => $request->ghoib ?? 0,
            'mental_moral' => $request->mental_moral,
            'mental_kedisiplinan' => $request->mental_kedisiplinan,
            'mental_kerajinan' => $request->mental_kerajinan,
            'mental_kebersihan' => $request->mental_kebersihan,
            'catatan_wali_kelas' => $request->catatan_wali_kelas,
            'ekstrakurikuler' => $ekskul
        ]);

        return response()->json([
            'success' => true,
            'raport' => $raport
        ]);
    }

    /**
     * API: Ambil data presensi + akhlak santri untuk auto-fill form raport KMI.
     * Dipanggil via AJAX ketika admin pilih santri (by no_induk) + input semester/tahun.
     */
    public function getSantriData(Request $request)
    {
        $noInduk      = $request->input('no_induk');
        $semester     = $request->input('semester');
        $tahunPelajaran = $request->input('tahun_pelajaran');

        $santri = \App\Models\Santri::where('no_induk', $noInduk)->first();

        if (!$santri) {
            return response()->json(['success' => false, 'message' => 'Santri tidak ditemukan']);
        }

        // Hitung presensi (seluruh semester, bukan per bulan saja)
        // Asumsikan semester 1: Juli-Desember, semester 2: Januari-Juni
        $tahun = (int) explode('/', $tahunPelajaran ?? date('Y') . '/' . (date('Y')+1))[0];
        if ($semester == 1) {
            $periodeAwal  = "$tahun-07-01";
            $periodeAkhir = "$tahun-12-31";
        } else {
            $periodeAkhir = ($tahun + 1) . "-06-30";
            $periodeAwal  = ($tahun + 1) . "-01-01";
        }

        $sakit = Presensi::where('santri_id', $santri->id)
            ->where('status', 'Sakit')
            ->whereBetween('tanggal', [$periodeAwal, $periodeAkhir])
            ->count();
        $izin = Presensi::where('santri_id', $santri->id)
            ->where('status', 'Izin')
            ->whereBetween('tanggal', [$periodeAwal, $periodeAkhir])
            ->count();
        $ghoib = Presensi::where('santri_id', $santri->id)
            ->where('status', 'Alfa')
            ->whereBetween('tanggal', [$periodeAwal, $periodeAkhir])
            ->count();

        // Ambil rata-rata nilai akhlak semester ini
        $akhlakQuery = AkhlakPenilaian::where('santri_id', $santri->id)
            ->whereBetween('tanggal', [$periodeAwal, $periodeAkhir]);

        $rataAdab         = $akhlakQuery->avg('skor_adab') ?? 0;
        $rataKedisiplinan = (clone $akhlakQuery)->avg('skor_kedisiplinan') ?? 0;
        $rataIbadah       = (clone $akhlakQuery)->avg('skor_ibadah') ?? 0;
        $rataKegiatan     = (clone $akhlakQuery)->avg('skor_kegiatan') ?? 0;
        $rataKebersihan   = (clone $akhlakQuery)->avg('skor_kebersihan') ?? 0;
        $rataKerajinan    = ($rataIbadah + $rataKegiatan) / 2;
        $hasAkhlak        = (clone $akhlakQuery)->count() > 0;

        // Konversi ke huruf (skala 1-4)
        $skorHuruf = function($rata) {
            if ($rata >= 3.5) return 'A';
            if ($rata >= 2.5) return 'B';
            if ($rata >= 1.5) return 'C';
            return 'D';
        };

        return response()->json([
            'success'      => true,
            'nama_santri'  => $santri->nama_lengkap,
            'kelas'        => $santri->kelas->nama_kelas ?? '',
            'sakit'        => $sakit,
            'izin'         => $izin,
            'ghoib'        => $ghoib,
            'has_akhlak'   => $hasAkhlak,
            'mental_moral'        => $hasAkhlak ? $skorHuruf($rataAdab) : null,
            'mental_kedisiplinan' => $hasAkhlak ? $skorHuruf($rataKedisiplinan) : null,
            'mental_kerajinan'    => $hasAkhlak ? $skorHuruf($rataKerajinan) : null,
            'mental_kebersihan'   => $hasAkhlak ? $skorHuruf($rataKebersihan) : null,
        ]);
    }
}
