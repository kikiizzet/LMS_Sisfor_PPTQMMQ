<?php

namespace App\Console\Commands;

use App\Models\Santri;
use App\Models\WaNotificationLog;
use App\Services\FonnteService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendProgressMingguan extends Command
{
    protected $signature   = 'wa:send-progress-mingguan';
    protected $description = 'Kirim laporan hafalan mingguan ke WA orang tua santri';

    public function handle(FonnteService $fonnte): int
    {
        $tglMulai   = Carbon::now()->subDays(7)->startOfDay();
        $tglSelesai = Carbon::now()->endOfDay();

        $santris = Santri::with(['kelas', 'tahfidzProgress' => function ($q) use ($tglMulai, $tglSelesai) {
            $q->whereBetween('tanggal', [$tglMulai->toDateString(), $tglSelesai->toDateString()]);
        }])->whereNotNull('no_wa_ortu')->where('no_wa_ortu', '!=', '')->get();

        $berhasil = 0;
        $gagal    = 0;

        foreach ($santris as $santri) {
            $pesan  = app(\App\Http\Controllers\WhatsappController::class)
                ->buildPesanMingguan($santri, $tglMulai, $tglSelesai);
            $result = $fonnte->send($santri->no_wa_ortu, $pesan);

            WaNotificationLog::create([
                'santri_id'     => $santri->id,
                'no_wa_tujuan'  => $fonnte->formatNomor($santri->no_wa_ortu),
                'jenis_pesan'   => 'mingguan',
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
