<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RaportController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\PublicRaportController;
use App\Http\Controllers\AkhlakController;

// Rute Bawaan Breeze (Login/Register)
require __DIR__.'/auth.php';

// Landing Page (Public - Tidak perlu login)
Route::get('/', function () {
    $publishedQuestions = \App\Models\Question::published()
        ->latest()
        ->take(10)
        ->get();
        
    $prestasis = \App\Models\Prestasi::where('is_active', true)->latest()->get();
    $penghargaans = \App\Models\Penghargaan::where('is_active', true)->latest()->get();
    $testimonis = \App\Models\Testimoni::where('is_active', true)->latest()->get();
    
    return view('landing', compact('publishedQuestions', 'prestasis', 'penghargaans', 'testimonis'));
})->name('landing');

// Halaman Donasi (Public - Tidak perlu login)
Route::get('/donasi', function () {
    $donasiPoster = \App\Models\Donasi::where('is_active', true)->latest()->first();
    return view('donasi', compact('donasiPoster'));
})->name('donasi');

// Chatbot Test Page (for debugging)
Route::get('/chatbot-test', function () {
    return view('chatbot-test');
});

// Submit Pertanyaan (Public - Tidak perlu login)
Route::post('/questions', [QuestionController::class, 'store'])->name('questions.store');

// Chatbot Test Endpoint
Route::get('/api/chatbot/test', function() {
    return response()->json([
        'success' => true,
        'message' => 'API is working!',
        'timestamp' => now()->toDateTimeString()
    ]);
});

// Chatbot Diagnostic Dashboard
Route::get('/chatbot-status', function() {
    $keysConfig = config('services.gemini.api_keys');
    if (is_string($keysConfig)) {
        $apiKeys = array_map('trim', explode(',', $keysConfig));
    } else {
        $apiKeys = is_array($keysConfig) ? $keysConfig : [];
    }

    // Hardcode model to reliable one for testing
    $model = 'gemini-2.5-flash';
    $results = [];

    foreach ($apiKeys as $index => $key) {
        if (empty($key)) continue;

        $startTime = microtime(true);
        $status = 'BERHASIL';
        $message = 'Koneksi sukses';
        $error = null;

        try {
            // Simple test call with strict timeout
            $response = Illuminate\Support\Facades\Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout(5)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}", [
                'contents' => [
                    ['parts' => [['text' => 'Tes koneksi singkat.']]]
                ]
            ]);

            if ($response->successful()) {
                $status = 'BERHASIL';
            } else {
                $status = 'GAGAL';
                $error = "HTTP " . $response->status() . ": " . Str::limit($response->body(), 100);
            }
        } catch (\Exception $e) {
            $status = 'GAGAL';
            $error = "Exception: " . $e->getMessage();
        }

        $duration = round(microtime(true) - $startTime, 2);

        $results[] = [
            'key_index' => $index + 1, // 1-based index for display
            'key_masked' => substr($key, 0, 4) . '...' . substr($key, -4),
            'status' => $status,
            'duration' => $duration . 's',
            'error' => $error,
        ];
    }

    return view('chatbot-status', compact('results', 'model'));
});

// Chatbot API (Public - Tidak perlu login)
Route::post('/api/chatbot/message', [\App\Http\Controllers\ChatbotController::class, 'sendMessage'])->name('chatbot.message');
Route::get('/api/chatbot/quick-replies', [\App\Http\Controllers\ChatbotController::class, 'getQuickReplies'])->name('chatbot.quickReplies');

// Raport Publik (Public - Orang tua akses via token, tanpa login)
Route::get('/raport/{token}', [PublicRaportController::class, 'show'])->name('raport.public');

// Semua rute di bawah ini HANYA bisa diakses jika sudah LOGIN
Route::middleware(['auth'])->group(function () {

    // Halaman Dashboard (setelah login) - Khusus Admin; Kepala Pesantren diarahkan ke SPK
    Route::get('/dashboard', [RaportController::class, 'dashboard'])
        ->middleware(['role:admin'])
        ->name('dashboard');

    // Semua rute manajemen di bawah ini HANYA untuk Admin/Musyrif
    Route::middleware(['role:admin'])->group(function () {
    // Halaman Entry Nilai
    Route::get('/input', [RaportController::class, 'index']);
    Route::post('/simpan-nilai', [RaportController::class, 'store']);

    // Halaman Daftar & Manajemen
    Route::get('/daftar', [RaportController::class, 'list']);
    Route::get('/edit-santri/{id}', [RaportController::class, 'edit']);
    Route::put('/update-santri/{id}', [RaportController::class, 'update']);
    Route::delete('/hapus-santri/{id}', [RaportController::class, 'destroy']);
    Route::delete('/hapus-semua-tahfidz', [RaportController::class, 'truncate'])->name('raport.truncate');

    // Halaman Cetak
    Route::get('/cetak/{id}', [RaportController::class, 'cetak'])->name('raport.cetak');
    Route::get('/cetak-semua', [RaportController::class, 'cetakSemua'])->name('raport.cetak_semua');

    // Halaman Rekapitulasi (KMI & Tahfidz)
    Route::get('/rekapitulasi', [RaportController::class, 'rekapitulasi'])->name('rekapitulasi');

    // Musyrif Management Routes (CRUD)
    Route::post('/musyrif/store', [App\Http\Controllers\MusyrifController::class, 'store']);
    Route::put('/musyrif/{id}', [App\Http\Controllers\MusyrifController::class, 'update']);
    Route::delete('/musyrif/{id}', [App\Http\Controllers\MusyrifController::class, 'destroy']);

    }); // end role:admin (tahfidz)

    // Logout route (semua user yang login)
    Route::post('/logout', [App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');

    // SPK Pemilihan Santri Berprestasi (Fuzzy-SAW) - Bisa diakses Admin & Kepala Pesantren (Hanya lihat ranking & breakdown)
    Route::middleware(['role:admin,kepala_pesantren'])->group(function () {
        Route::get('/admin/spk-fuzzy-saw', [\App\Http\Controllers\SpkController::class, 'index'])->name('admin.spk.index');
        Route::get('/admin/spk-fuzzy-saw/transparansi/{santriId}', [\App\Http\Controllers\SpkController::class, 'transparansi'])->name('admin.spk.transparansi');
    });

    Route::middleware(['role:admin'])->group(function () {
    // Cetak SPK hanya untuk Admin
    Route::get('/admin/spk-fuzzy-saw/cetak', [\App\Http\Controllers\SpkController::class, 'cetak'])
        ->middleware(['role:admin'])
        ->name('admin.spk.cetak');
    // Raport KMI Management Routes
    Route::get('/raport-kmi', [App\Http\Controllers\RaportKmiController::class, 'index'])->name('raport-kmi.index');
    Route::get('/raport-kmi/create', [App\Http\Controllers\RaportKmiController::class, 'create'])->name('raport-kmi.create');
    Route::post('/raport-kmi/store', [App\Http\Controllers\RaportKmiController::class, 'store'])->name('raport-kmi.store');
    Route::get('/raport-kmi/edit/{id}', [App\Http\Controllers\RaportKmiController::class, 'edit'])->name('raport-kmi.edit');
    Route::put('/raport-kmi/update/{id}', [App\Http\Controllers\RaportKmiController::class, 'update'])->name('raport-kmi.update');
    Route::delete('/raport-kmi/hapus/{id}', [App\Http\Controllers\RaportKmiController::class, 'destroy'])->name('raport-kmi.destroy');
    Route::get('/raport-kmi/cetak/{id}', [App\Http\Controllers\RaportKmiController::class, 'cetak'])->name('raport-kmi.cetak');
    Route::post('/raport-kmi/import', [App\Http\Controllers\RaportKmiController::class, 'importCsv'])->name('raport-kmi.import');
    Route::post('/raport-kmi/preview-import', [App\Http\Controllers\RaportKmiController::class, 'previewImport'])->name('raport-kmi.preview-import');
    Route::get('/raport-kmi/download-template', [App\Http\Controllers\RaportKmiController::class, 'downloadTemplate'])->name('raport-kmi.download-template');
    Route::get('/raport-kmi/grid', [App\Http\Controllers\RaportKmiController::class, 'grid'])->name('raport-kmi.grid');
    Route::post('/raport-kmi/store-ajax', [App\Http\Controllers\RaportKmiController::class, 'storeAjax'])->name('raport-kmi.store-ajax');
    Route::post('/raport-kmi/update-score', [App\Http\Controllers\RaportKmiController::class, 'updateScoreAjax'])->name('raport-kmi.update-score');
    Route::post('/raport-kmi/update-detail', [App\Http\Controllers\RaportKmiController::class, 'updateDetailAjax'])->name('raport-kmi.update-detail');
    // API: auto-fill data santri untuk form raport KMI
    Route::get('/raport-kmi/get-santri-data', [App\Http\Controllers\RaportKmiController::class, 'getSantriData'])->name('raport-kmi.get-santri-data');

    // Admin Question Management (FAQ/Comment System)
    Route::get('/admin/questions', [QuestionController::class, 'index'])->name('admin.questions.index');
    Route::post('/admin/questions', [QuestionController::class, 'storeAdmin'])->name('admin.questions.store');
    Route::put('/admin/questions/{question}', [QuestionController::class, 'update'])->name('admin.questions.update');
    Route::post('/admin/questions/{question}/publish', [QuestionController::class, 'togglePublish'])->name('admin.questions.publish');
    Route::delete('/admin/questions/{question}', [QuestionController::class, 'destroy'])->name('admin.questions.destroy');

    // Generate Token Raport (Admin only)
    Route::post('/generate-token', [PublicRaportController::class, 'generateToken'])->name('raport.generate-token');

    // Admin Data Management
    Route::resource('/admin/prestasi', \App\Http\Controllers\PrestasiController::class)->names('admin.prestasi')->except(['show']);
    Route::resource('/admin/penghargaan', \App\Http\Controllers\PenghargaanController::class)->names('admin.penghargaan')->except(['show']);
    Route::resource('/admin/testimoni', \App\Http\Controllers\TestimoniController::class)->names('admin.testimoni')->except(['show']);
    Route::resource('/admin/donasi', \App\Http\Controllers\DonasiController::class)->names('admin.donasi')->except(['show']);

    // Master Data Management Routes
    Route::resource('/admin/guru', \App\Http\Controllers\GuruController::class)->names('admin.guru')->except(['show']);
    Route::resource('/admin/kelas', \App\Http\Controllers\KelasController::class)->names('admin.kelas')->except(['show']);
    Route::resource('/admin/ekstrakurikuler', \App\Http\Controllers\EkstrakurikulerController::class)->names('admin.ekstrakurikuler')->except(['show']);
    Route::resource('/admin/teaching', \App\Http\Controllers\TeachingController::class)->names('admin.teaching')->except(['show']);
    Route::resource('/admin/santri', \App\Http\Controllers\SantriController::class)->names('admin.santri')->except(['show']);
    Route::get('/admin/tahfidz/penugasan', [\App\Http\Controllers\SantriController::class, 'assignments'])->name('admin.santri.assignments');
    Route::put('/admin/tahfidz/penugasan', [\App\Http\Controllers\SantriController::class, 'updateAssignments'])->name('admin.santri.assignments.update');
    Route::get('/admin/mutasi-kelas', [\App\Http\Controllers\MutasiKelasController::class, 'index'])->name('admin.mutasi-kelas.index');
    Route::post('/admin/mutasi-kelas/proses', [\App\Http\Controllers\MutasiKelasController::class, 'proses'])->name('admin.mutasi-kelas.proses');

    // Penilaian Akhlak Harian (Buku Mutabaah Digital)
    Route::get('/admin/akhlak', [AkhlakController::class, 'index'])->name('admin.akhlak.index');
    Route::get('/admin/akhlak/create', [AkhlakController::class, 'create'])->name('admin.akhlak.create');
    Route::post('/admin/akhlak', [AkhlakController::class, 'store'])->name('admin.akhlak.store');
    Route::get('/admin/akhlak/{akhlak}/edit', [AkhlakController::class, 'edit'])->name('admin.akhlak.edit');
    Route::put('/admin/akhlak/{akhlak}', [AkhlakController::class, 'update'])->name('admin.akhlak.update');
    Route::delete('/admin/akhlak/{akhlak}', [AkhlakController::class, 'destroy'])->name('admin.akhlak.destroy');
    Route::get('/admin/akhlak/rekap', [AkhlakController::class, 'rekap'])->name('admin.akhlak.rekap');
    Route::post('/admin/akhlak/sinkron-raport-kmi', [AkhlakController::class, 'sinkronRaportKmi'])->name('admin.akhlak.sinkron-raport-kmi');

    // Presensi / Absensi Harian Santri
    Route::get('/admin/presensi', [\App\Http\Controllers\PresensiController::class, 'index'])->name('admin.presensi.index');
    Route::post('/admin/presensi', [\App\Http\Controllers\PresensiController::class, 'store'])->name('admin.presensi.store');
    Route::get('/admin/presensi/rekap', [\App\Http\Controllers\PresensiController::class, 'rekap'])->name('admin.presensi.rekap');
    Route::post('/admin/presensi/update-single', [\App\Http\Controllers\PresensiController::class, 'updateSingle'])->name('admin.presensi.update-single');
    Route::get('/admin/presensi/summary/{no_induk}', [\App\Http\Controllers\PresensiController::class, 'getSummary'])->name('admin.presensi.summary');

    // Progress Hafalan Santri (Buku Mutabaah Tahfidz)
    Route::get('/admin/tahfidz-progress', [\App\Http\Controllers\TahfidzProgressController::class, 'index'])->name('admin.tahfidz-progress.index');
    Route::get('/admin/tahfidz-progress/create', [\App\Http\Controllers\TahfidzProgressController::class, 'create'])->name('admin.tahfidz-progress.create');
    Route::post('/admin/tahfidz-progress', [\App\Http\Controllers\TahfidzProgressController::class, 'store'])->name('admin.tahfidz-progress.store');
    Route::get('/admin/tahfidz-progress/{id}/edit', [\App\Http\Controllers\TahfidzProgressController::class, 'edit'])->name('admin.tahfidz-progress.edit');
    Route::put('/admin/tahfidz-progress/{id}', [\App\Http\Controllers\TahfidzProgressController::class, 'update'])->name('admin.tahfidz-progress.update');
    Route::delete('/admin/tahfidz-progress/{id}', [\App\Http\Controllers\TahfidzProgressController::class, 'destroy'])->name('admin.tahfidz-progress.destroy');
    Route::get('/admin/tahfidz-progress/rekap', [\App\Http\Controllers\TahfidzProgressController::class, 'rekap'])->name('admin.tahfidz-progress.rekap');

    // Notifikasi WhatsApp (Fonnte API)
    Route::post('/admin/whatsapp/kirim-mingguan', [\App\Http\Controllers\WhatsappController::class, 'kirimMingguan'])->name('admin.wa.kirim-mingguan');
    Route::post('/admin/whatsapp/kirim-semester', [\App\Http\Controllers\WhatsappController::class, 'kirimSemester'])->name('admin.wa.kirim-semester');
    Route::get('/admin/whatsapp/riwayat', [\App\Http\Controllers\WhatsappController::class, 'riwayat'])->name('admin.wa.riwayat');

    // SPK Pemilihan Santri Berprestasi (Kirim WA hanya oleh Admin)
    Route::post('/admin/spk-fuzzy-saw/kirim-wa', [\App\Http\Controllers\SpkController::class, 'kirimWa'])
        ->name('admin.spk.kirim-wa');
    }); // end role:admin
});
