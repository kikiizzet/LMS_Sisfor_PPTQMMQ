<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    protected string $token;
    protected string $url;

    public function __construct()
    {
        $this->token = config('services.fonnte.token', '');
        $this->url   = config('services.fonnte.url', 'https://api.fonnte.com/send');
    }

    /**
     * Format nomor WA ke format internasional tanpa + (cth: 6281234567890)
     */
    public function formatNomor(string $nomor): string
    {
        // Hapus semua spasi dan tanda baca selain angka
        $nomor = preg_replace('/[^0-9]/', '', $nomor);

        if (str_starts_with($nomor, '62')) {
            return $nomor;
        }

        if (str_starts_with($nomor, '0')) {
            return '62' . substr($nomor, 1);
        }

        return '62' . $nomor;
    }

    /**
     * Kirim pesan WA via Fonnte
     * @return array{success: bool, message: string, response: array}
     */
    public function send(string $nomorWa, string $pesan): array
    {
        if (empty($this->token) || $this->token === 'your_fonnte_token_here') {
            return [
                'success' => false,
                'message' => 'FONNTE_TOKEN belum dikonfigurasi di file .env',
                'response' => [],
            ];
        }

        $nomor = $this->formatNomor($nomorWa);

        try {
            $response = Http::timeout(30)
                ->withHeaders(['Authorization' => $this->token])
                ->asForm()
                ->post($this->url, [
                    'target'      => $nomor,
                    'message'     => $pesan,
                    'countryCode' => '62',
                ]);

            $data = $response->json() ?? [];
            $success = $response->successful() && ($data['status'] ?? false) === true;

            return [
                'success'  => $success,
                'message'  => $data['detail'] ?? ($success ? 'Pesan berhasil dikirim' : 'Gagal mengirim pesan'),
                'response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('FonnteService error: ' . $e->getMessage());

            return [
                'success'  => false,
                'message'  => 'Error koneksi: ' . $e->getMessage(),
                'response' => [],
            ];
        }
    }
}

