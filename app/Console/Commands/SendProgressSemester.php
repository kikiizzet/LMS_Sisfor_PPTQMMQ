<?php

namespace App\Console\Commands;

use App\Models\Santri;
use App\Models\WaNotificationLog;
use App\Services\FonnteService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendProgressSemester extends Command
{
    protected $signature   = 'wa:send-progress-semester {--semester=1 : 1 (Ganjil) atau 2 (Genap)} {--tahun= : Tahun pelajaran, cth: 2026/2027}';
    protected $description = 'Kirim laporan hafalan akhir semester ke WA orang tua santri';

    public function handle(FonnteService $fonnte): int
    {
        $semester       = $this->option('semester');
        $tahunPelajaran = $this->option('tahun') ?? (Carbon::now()->year . '/' . (Carbon::now()->year + 1));

        $tahun = (int) explode('/', $tahunPelajaran)[0];
        if ($semester == '1') {
            $tglMulai   = Carbon::create($tahun, 7, 1)->startOfDay();
            $tglSelesai = Carbon::create($tahun, 12, 31)->endOfDay();
        } else {
            $tglMulai   = Carbon::create($tahun + 1, 1, 1)->startOfDay();
            $tglSelesai = Carbon::create($tahun + 1, 6, 30)->endOfDay();
        }

        $this->info("Mengirim laporan Semester {$semester} T.A. {$tahunPelajaran}...");

        $santris = Santri::with(['kelas', 'tahfidzProgress' => function ($q) use ($tglMulai, $tglSelesai) {
            $q->whereBetween('tanggal', [$tglMulai->toDateString(), $tglSelesai->toDateString()]);
        }])->whereNotNull('no_wa_ortu')->where('no_wa_ortu', '!=', '')->get();

        $berhasil = 0;
        $gagal    = 0;

        foreach ($santris as $santri) {
            $pesan  = app(\App\Http\Controllers\WhatsappController::class)
                ->buildPesanSemester($santri, $semester, $tahunPelajaran, $tglMulai, $tglSelesai);
            $result = $fonnte->send($santri->no_wa_ortu, $pesan);

            WaNotificationLog::create([
                'santri_id'     => $santri->id,
                'no_wa_tujuan'  => $fonnte->formatNomor($santri->no_wa_ortu),
                'jenis_pesan'   => 'semester',
                'pesan'         => $pesan,
                'status'        => $result['success'] ? 'terkirim' : 'gagal',
                'catatan_error' => $result['success'] ? null : $result['message'],
                'dikirim_pada'  => now(),
            ]);

            $result['success'] ? $berhasil++ : $gagal++;
            $this->line("  [{$santri->nama_lengkap}] " . ($result['success'] ? 'OK' : 'GAGAL: ' . $result['message']));
        }

        $this->info("Selesai. Berhasil: {$berhasil}, Gagal: {$gagal}.");
        return Command::SUCCESS;
    }
}
