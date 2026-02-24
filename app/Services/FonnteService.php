<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    protected string $token;
    protected string $apiEndpoint = 'https://api.fonnte.com/send';

    public function __construct()
    {
        $this->token = (string) config('services.fonnte.token');
    }

    public function sendMessage(string $to, string $message): bool
    {
        try {

            if (empty($this->token)) {
                Log::error('Fonnte token kosong. Cek config/services.php dan .env');
                return false;
            }

            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => $this->token,
                ])
                ->post($this->apiEndpoint, [
                    'target'  => $to,
                    'message' => $message,
                ]);

            if ($response->failed()) {
                Log::error('Fonnte API gagal.', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return false;
            }

            Log::info('Fonnte message success', [
                'to' => $to,
                'response' => $response->json(),
            ]);

            return true;

        } catch (\Throwable $e) {

            Log::error('Fonnte Exception: ' . $e->getMessage());
            Log::error($e->getTraceAsString());

            return false;
        }
    }
}
