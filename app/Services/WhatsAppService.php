<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public static function send(?string $phone, string $message): bool
    {
        $token = config('services.fonnte.token');

        if (! $token || ! $phone) {
            return false;
        }

        // Ubah format 08xxx atau +628xxx menjadi 628xxx
        $target = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($target, '0')) {
            $target = '62'.substr($target, 1);
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->timeout(10)->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62',
            ]);

            if (! $response->successful() || $response->json('status') === false) {
                Log::warning('Gagal kirim WA Fonnte', [
                    'target' => $target,
                    'http_status' => $response->status(),
                    'response' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Error koneksi WA Fonnte: '.$e->getMessage());

            return false;
        }
    }
}
