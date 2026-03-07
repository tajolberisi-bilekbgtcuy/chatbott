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

    public function sendMessage(string $to, string $message, string $url = ''): bool
    {
        try {

            if (empty($this->token)) {
                Log::error('Fonnte token kosong. Cek config/services.php dan .env');
                return false;
            }

            $payload = [
                'target'  => $to,
                'message' => $message,
            ];

            if (!empty($url)) {
                $payload['url'] = $url;
            }

            Log::info('Sending request to Fonnte', ['payload' => $payload]);

            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => $this->token,
                ])
                ->post($this->apiEndpoint, $payload);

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
