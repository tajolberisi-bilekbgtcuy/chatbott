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
        $this->token = config('services.fonnte.token');
    }

    /**
     * Send a message to a recipient using Fonnte API.
     *
     * @param string $to
     * @param string $message
     * @return bool
     */
    public function sendMessage(string $to, string $message): bool
    {
        if (empty($this->token)) {
            Log::error('Fonnte API token is not set.');
            return false;
        }

        $response = Http::withHeaders([
            'Authorization' => $this->token,
        ])->post($this->apiEndpoint, [
            'target' => $to,
            'message' => $message,
        ]);

        if ($response->failed()) {
            Log::error('Fonnte API request failed.', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            return false;
        }

        Log::info('Fonnte message sent successfully.', [
            'to' => $to,
            'response' => $response->json(),
        ]);

        return true;
    }
}
