<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;

class TranslationApiTest extends TestCase
{
    // ❌ Don't use RefreshDatabase here — we want existing big dataset

    public function test_can_create_translation()
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/translations', [
                'key' => 'greeting_test_' . uniqid(),
                'locales' => [
                    'en' => 'Hello',
                    'fr' => 'Bonjour'
                ]
            ]);

        $response->assertStatus(201);
    }

    public function test_export_is_fast_with_large_dataset()
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $start = microtime(true);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/export/translations?locale=en')
            ->assertStatus(200);

        $duration = microtime(true) - $start;
        $this->assertTrue(
            $duration < 0.5,
            "Export took too long: {$duration}s — optimize your query or caching."
        );
    }
}
