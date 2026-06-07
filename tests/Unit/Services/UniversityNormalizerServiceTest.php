<?php

namespace Tests\Unit\Services;

use App\Services\UniversityNormalizerService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class UniversityNormalizerServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Clear cache before each test
        Cache::flush();
    }

    public function test_resolve_local_aliases(): void
    {
        $service = new UniversityNormalizerService();

        // Testing direct local aliases
        $this->assertEquals('Universitas Negeri Surabaya', $service->normalize('unesa'));
        $this->assertEquals('Universitas Negeri Surabaya', $service->normalize('Unesa '));
        $this->assertEquals('Institut Teknologi Sepuluh Nopember', $service->normalize('ITS'));
        $this->assertEquals('Universitas Indonesia', $service->normalize('ui'));
        $this->assertEquals('Universitas Brawijaya', $service->normalize('univ brawijaya'));
    }

    public function test_bypass_llm_in_testing_environment(): void
    {
        $service = new UniversityNormalizerService();

        // When testing is active and test_llm config is false, unknown names should bypass LLM
        config(['services.univ_normalizer.test_llm' => false]);
        Http::fake();

        $result = $service->normalize('Kampus Keren Banget');
        $this->assertEquals('Kampus Keren Banget', $result);
        Http::assertNothingSent();
    }

    public function test_normalizer_calls_groq_api_and_caches_result(): void
    {
        $service = new UniversityNormalizerService();

        // Enable LLM tests
        config(['services.univ_normalizer.test_llm' => true]);
        config(['services.groq.api_keys' => ['mock_groq_key']]);
        config(['services.groq.endpoint' => 'https://api.groq.mock/v1/chat/completions']);

        Http::fake([
            'https://api.groq.mock/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => 'Universitas Negeri Jakarta'
                        ]
                    ]
                ]
            ], 200)
        ]);

        // First call - should trigger HTTP request
        $result = $service->normalize('unj');
        $this->assertEquals('Universitas Negeri Jakarta', $result);

        // Assert HTTP called once
        Http::assertSentCount(1);

        // Second call - should retrieve from cache, no new HTTP request
        $result2 = $service->normalize('unj');
        $this->assertEquals('Universitas Negeri Jakarta', $result2);
        Http::assertSentCount(1);
    }

    public function test_normalizer_falls_back_to_gemini_if_groq_fails(): void
    {
        $service = new UniversityNormalizerService();

        config(['services.univ_normalizer.test_llm' => true]);
        config(['services.groq.api_keys' => ['mock_groq_key']]);
        config(['services.groq.endpoint' => 'https://api.groq.mock/v1/chat/completions']);
        config(['services.gemini.api_keys' => ['mock_gemini_key']]);
        config(['services.gemini.endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent']);

        Http::fake([
            'https://api.groq.mock/*' => Http::response('Groq Error', 500),
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => 'Universitas Lambung Mangkurat'
                                ]
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $result = $service->normalize('ulm');
        $this->assertEquals('Universitas Lambung Mangkurat', $result);
    }

    public function test_normalizer_falls_back_to_original_input_on_failure(): void
    {
        $service = new UniversityNormalizerService();

        config(['services.univ_normalizer.test_llm' => true]);
        config(['services.groq.api_keys' => ['mock_groq_key']]);
        config(['services.groq.endpoint' => 'https://api.groq.mock/v1/chat/completions']);
        config(['services.gemini.api_keys' => ['mock_gemini_key']]);
        config(['services.gemini.endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent']);

        // Mock both failing
        Http::fake([
            'https://api.groq.mock/*' => Http::response('Groq Error', 500),
            'https://generativelanguage.googleapis.com/*' => Http::response('Gemini Error', 500)
        ]);

        $result = $service->normalize('Kampus Tidak Terkenal');
        $this->assertEquals('Kampus Tidak Terkenal', $result);
    }
}
