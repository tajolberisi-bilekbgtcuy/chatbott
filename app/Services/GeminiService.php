<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected string $apiKey;
    protected string $baseUri;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('gemini.api_key') ?? '';
        $this->baseUri = config('gemini.base_uri') ?? 'https://generativelanguage.googleapis.com/v1beta/';
        $this->model = config('gemini.model') ?? 'gemini-2.5-flash';
    }

    /**
     * Generate 5 multiple choice questions from text
     */
    public function generateQuestionsFromText(string $material): array
    {
        if (empty($this->apiKey)) {
            Log::error('Gemini API key is not set.');
            return [];
        }

        if (strlen(trim($material)) < 20) {
            Log::warning('Material too short for question generation.');
            return [];
        }

        $prompt = $this->createPrompt($material);

        // Menggunakan konstruksi URL yang lebih aman
        $url = $this->baseUri . 'models/' . $this->model . ':generateContent';

        Log::info('Sending request to Gemini API', [
            'model' => $this->model,
            'material_length' => strlen($material)
        ]);

        try {
            $response = Http::timeout(90)
                ->withQueryParameters(['key' => $this->apiKey])
                ->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 2048,
                ],
            ]);

            if ($response->failed()) {
                Log::error('Gemini API request failed.', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message', 'Unknown Error'),
                    'body' => $response->body(),
                ]);
                return [];
            }

            return $this->parseResponse($response->body());

        }
        catch (\Exception $e) {
            Log::error('Gemini API exception.', [
                'message' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Build prompt
     */
    private function createPrompt(string $material): string
    {
        return <<<PROMPT
You are an expert instructional designer.

Generate exactly 5 multiple-choice questions based on the text or pdf or link youtube below.
The questions, options, and explanations MUST be in Indonesian (Bahasa Indonesia).

IMPORTANT: Return the response as a PURE JSON string. Do NOT wrap the JSON in markdown code blocks like ```json ... ```.

Return ONLY valid JSON with this exact structure:

{
  "questions": [
    {
      "question_text": "string",
      "option_a": "string",
      "option_b": "string",
      "option_c": "string",
      "option_d": "string",
      "correct_answer": "a",
      "explanation": "string",
      "points": 10
    }
  ]
}

Note:
1. "correct_answer" MUST be lowercase 'a', 'b', 'c', or 'd'.
2. Do NOT use backticks (`) inside any of the strings. Use single quotes if needed.
3. Ensure the JSON is valid and can be parsed by json_decode in PHP.

Material:
{$material}
PROMPT;
    }

    /**
     * Parse Gemini response safely
     */
    private function parseResponse(string $responseBody): array
    {
        $decoded = json_decode($responseBody, true);

        $textContent = data_get($decoded, 'candidates.0.content.parts.0.text');

        if (!$textContent) {
            Log::error('Gemini response missing text.', [
                'response' => $responseBody
            ]);
            return [];
        }

        // Remove markdown formatting if AI wraps JSON
        $cleaned = preg_replace('/```json|```/', '', $textContent);
        $cleaned = trim($cleaned);

        // Remove non-printable control characters that could break JSON parsing
        $cleaned = preg_replace('/[\x00-\x1F\x7F]/', '', $cleaned);

        Log::debug('Cleaned AI output for JSON parsing', [
            'raw_text' => $textContent,
            'cleaned_text' => $cleaned
        ]);

        $questionsData = json_decode($cleaned, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Failed to decode AI JSON.', [
                'error' => json_last_error_msg(),
                'ai_output' => $cleaned
            ]);
            return [];
        }

        if (!isset($questionsData['questions']) || !is_array($questionsData['questions'])) {
            Log::error('Invalid JSON structure from AI.', [
                'decoded' => $questionsData
            ]);
            return [];
        }

        return $questionsData['questions'];
    }

    /**
     * Answer a user question based on the provided material context
     */
    public function answerQuestion(string $question, string $materialContext): string
    {
        if (empty($this->apiKey)) {
            Log::error('Gemini API key is not set.');
            return "Mohon maaf, layanan AI sedang tidak tersedia (API Key missing).";
        }

        $prompt = <<<PROMPT
You are a helpful and polite instructional assistant AI.
Your task is to answer the user's question based ONLY on the provided Context Material.
If the answer is not in the material, simply say that the information is not covered in the current module.
Do not use prior external knowledge beyond the provided context.
Answer safely, friendly, and in Indonesian language. Limit your answer to 3-5 short paragraphs.

Context Material:
{$materialContext}

User Question:
{$question}
PROMPT;

        $url = $this->baseUri . 'models/' . $this->model . ':generateContent';

        try {
            $response = Http::timeout(60)
                ->withQueryParameters(['key' => $this->apiKey])
                ->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.4,
                    'maxOutputTokens' => 1024,
                ],
            ]);

            if ($response->failed()) {
                Log::error('Gemini API Q&A request failed.', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message', 'Unknown Error'),
                ]);
                return "Mohon maaf, saya gagal terhubung ke AI server. Silakan coba sebentar lagi.";
            }

            $decoded = $response->json();
            $textContent = data_get($decoded, 'candidates.0.content.parts.0.text');

            if (!$textContent) {
                return "Mohon maaf, saya tidak dapat merangkai urutan jawaban saat ini.";
            }

            return trim($textContent);

        }
        catch (\Exception $e) {
            Log::error('Gemini API Q&A exception.', [
                'message' => $e->getMessage(),
            ]);
            return "Mohon maaf, terjadi kesalahan pada AI server.";
        }
    }
}