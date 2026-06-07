<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class UniversityNormalizerService
{
    /**
     * Normalizes a university name using local fast-path, caching, and LLM API.
     */
    public function normalize(?string $name): ?string
    {
        if (empty($name)) {
            return $name;
        }

        $trimmed = trim($name);
        $lower = strtolower($trimmed);

        // 1. Fast path: check local aliases
        $localResolved = $this->resolveLocalAlias($lower);
        if ($localResolved !== null) {
            return $localResolved;
        }

        // If in test environment, bypass LLM API to keep tests fast/deterministic
        if (app()->environment('testing') && !config('services.univ_normalizer.test_llm', false)) {
            return $trimmed;
        }

        // 2. Cache path: check cached normalizations
        $cacheKey = 'univ_norm_' . md5($lower);
        return Cache::rememberForever($cacheKey, function () use ($trimmed) {
            // 3. AI path: ask LLM
            $result = $this->tryGroq($trimmed);
            if ($result) {
                return $result;
            }

            $result = $this->tryGemini($trimmed);
            if ($result) {
                return $result;
            }

            // Fallback to original input
            return $trimmed;
        });
    }

    private function resolveLocalAlias(string $lower): ?string
    {
        $aliases = [
            'unesa' => 'Universitas Negeri Surabaya',
            'ui' => 'Universitas Indonesia',
            'itb' => 'Institut Teknologi Bandung',
            'its' => 'Institut Teknologi Sepuluh Nopember',
            'ugm' => 'Universitas Gadjah Mada',
            'unair' => 'Universitas Airlangga',
            'um' => 'Universitas Negeri Malang',
            'ub' => 'Universitas Brawijaya',
            'undip' => 'Universitas Diponegoro',
            'unpad' => 'Universitas Padjadjaran',
            'uns' => 'Universitas Sebelas Maret',
            'unhas' => 'Universitas Hasanuddin',
            'usu' => 'Universitas Sumatera Utara',
            'unand' => 'Universitas Andalas',
            'uny' => 'Universitas Negeri Yogyakarta',
            'ipb' => 'Institut Pertanian Bogor',
            'binus' => 'Universitas Bina Nusantara',
            'telkom' => 'Universitas Telkom',
            'upn jatim' => 'UPN Veteran Jawa Timur',
            'upnjatim' => 'UPN Veteran Jawa Timur',
            'upn veteran jawa timur' => 'UPN Veteran Jawa Timur',
            'upn veteran jt' => 'UPN Veteran Jawa Timur',
            'universitas brawijaya malang' => 'Universitas Brawijaya',
            'univ brawijaya' => 'Universitas Brawijaya',
            'universitas airlangga surabaya' => 'Universitas Airlangga',
            'univ airlangga' => 'Universitas Airlangga',
            'universitas negeri malang' => 'Universitas Negeri Malang',
            'univ negeri malang' => 'Universitas Negeri Malang',
            'universitas indonesia jakarta' => 'Universitas Indonesia',
            'univ indonesia' => 'Universitas Indonesia',
            'institut teknologi sepuluh nopember surabaya' => 'Institut Teknologi Sepuluh Nopember',
            'its surabaya' => 'Institut Teknologi Sepuluh Nopember',
            'universitas negeri surabaya' => 'Universitas Negeri Surabaya',
            'univ negeri surabaya' => 'Universitas Negeri Surabaya',
        ];

        return $aliases[$lower] ?? null;
    }

    private function tryGroq(string $name): ?string
    {
        $apiKeys = config('services.groq.api_keys');
        if (empty($apiKeys)) {
            $singleKey = config('services.groq.api_key');
            $apiKeys = $singleKey ? [$singleKey] : [];
        }

        if (empty($apiKeys)) {
            return null;
        }

        $prompt = $this->buildPrompt($name);

        foreach ($apiKeys as $index => $apiKey) {
            $apiKey = trim($apiKey);
            if (empty($apiKey)) {
                continue;
            }

            try {
                $response = Http::timeout(5)
                    ->withToken($apiKey)
                    ->post(config('services.groq.endpoint'), [
                        'model'       => config('services.groq.model', 'meta-llama/llama-4-scout-17b-16e-instruct'),
                        'messages'    => [
                            ['role' => 'system', 'content' => 'Kamu adalah asisten normalisasi data pendidikan Indonesia. Tuliskan output murni nama resmi kampus/universitas saja, tanpa penambahan kata, penjelasan, tanda kutip, atau markdown.'],
                            ['role' => 'user',   'content' => $prompt],
                        ],
                        'max_tokens'  => 100,
                        'temperature' => 0.1,
                    ]);

                if ($response->successful()) {
                    $text = trim($response->json('choices.0.message.content'));
                    if (!empty($text)) {
                        return $this->cleanResponse($text, $name);
                    }
                }

                Log::warning("Groq university normalization API key at index $index failed with status " . $response->status() . ": " . $response->body());
            } catch (\Throwable $e) {
                Log::warning("Groq university normalization API key at index $index failed with exception: " . $e->getMessage());
            }
        }

        return null;
    }

    private function tryGemini(string $name): ?string
    {
        $apiKeys = config('services.gemini.api_keys');
        if (empty($apiKeys)) {
            $singleKey = config('services.gemini.api_key');
            $apiKeys = $singleKey ? [$singleKey] : [];
        }

        if (empty($apiKeys)) {
            return null;
        }

        $prompt = "Kamu adalah asisten normalisasi data pendidikan Indonesia. Tuliskan output murni nama resmi kampus/universitas saja, tanpa penambahan kata, penjelasan, tanda kutip, atau markdown.\n\n" . $this->buildPrompt($name);

        foreach ($apiKeys as $index => $apiKey) {
            $apiKey = trim($apiKey);
            if (empty($apiKey)) {
                continue;
            }

            try {
                $response = Http::timeout(5)->post(
                    config('services.gemini.endpoint') . '?key=' . $apiKey,
                    [
                        'contents' => [
                            ['parts' => [['text' => $prompt]]]
                        ],
                        'generationConfig' => [
                            'maxOutputTokens' => 100,
                            'temperature'     => 0.1,
                        ],
                    ]
                );

                if ($response->successful()) {
                    $text = trim($response->json('candidates.0.content.parts.0.text'));
                    if (!empty($text)) {
                        return $this->cleanResponse($text, $name);
                    }
                }

                Log::warning("Gemini university normalization API key at index $index failed with status " . $response->status() . ": " . $response->body());
            } catch (\Throwable $e) {
                Log::warning("Gemini university normalization API key at index $index failed with exception: " . $e->getMessage());
            }
        }

        return null;
    }

    private function buildPrompt(string $name): string
    {
        return "Normalisasikan nama kampus/universitas berikut ke nama resminya di Indonesia dengan format Title Case.\n" .
               "Contoh:\n" .
               "- 'unesa' menjadi 'Universitas Negeri Surabaya'\n" .
               "- 'its' menjadi 'Institut Teknologi Sepuluh Nopember'\n" .
               "- 'ui jakarta' menjadi 'Universitas Indonesia'\n" .
               "- 'uny jogja' menjadi 'Universitas Negeri Yogyakarta'\n\n" .
               "Input: \"{$name}\"\n" .
               "Output HANYA nama resmi kampus/universitasnya saja, jangan sertakan kata pengantar, penjelasan, tanda kutip, backticks, atau karakter ekstra.";
    }

    private function cleanResponse(string $text, string $original): string
    {
        // Remove surrounding quotes or backticks if LLM returns them
        $text = trim($text, "\"'` \t\n\r\0\x0B");
        if (empty($text)) {
            return $original;
        }
        return $text;
    }
}
