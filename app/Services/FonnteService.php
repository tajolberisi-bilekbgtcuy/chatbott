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

    public function sendMessage(string $to, string $message, string $fileOrUrl = '', string $filename = ''): bool
    {
        try {

            if (empty($this->token)) {
                Log::error('Fonnte token kosong. Cek config/services.php dan .env');
                return false;
            }

            $request = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => $this->token,
                ]);

            $payload = [
                'target'  => $to,
                'message' => $message,
                'delay'   => '2', // Added delay for better delivery
            ];

            // Logika: Cek apakah $fileOrUrl adalah path file lokal yang ada di server
            if (!empty($fileOrUrl)) {
                if (file_exists($fileOrUrl)) {
                    // Jika file ada di server, gunakan attach (Upload Mode)
                    $fileContent = file_get_contents($fileOrUrl);
                    $nameToSend = $filename ?: basename($fileOrUrl);
                    
                    $request->attach('file', $fileContent, $nameToSend);
                    
                    // Fonnte juga mendukung parameter 'filename' secara terpisah untuk beberapa tipe file
                    $payload['filename'] = $nameToSend;
                    
                    Log::info('Sending file via Upload mode', ['path' => $fileOrUrl]);
                } else {
                    // Jika bukan file lokal, asumsikan ini adalah URL (URL Mode)
                    $payload['url'] = $fileOrUrl;
                    if (!empty($filename)) {
                        $payload['filename'] = $filename;
                    }
                    Log::info('Sending file via URL mode', ['url' => $fileOrUrl]);
                }
            }

            Log::info('Sending request to Fonnte', ['target' => $to]);

            $response = $request->post($this->apiEndpoint, $payload);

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
            return false;
        }
    }
}
