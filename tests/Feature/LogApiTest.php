<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class LogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! config('jwt.secret')) {
            config(['jwt.secret' => 'testing-secret-webservice-praktikum']);
        }

        $this->seed();
    }

    /** @return array<string,mixed> Baris log (ter-decode) yang request_id-nya cocok */
    private function logLineFor(string $requestId): array
    {
        foreach (glob(storage_path('logs/api-*.log')) ?: [] as $file) {
            $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
            foreach (array_reverse($lines) as $line) {
                if (str_contains($line, $requestId)) {
                    return json_decode($line, true);
                }
            }
        }

        $this->fail("Baris log untuk request_id {$requestId} tidak ditemukan.");
    }

    public function test_login_is_logged_info_with_password_redacted_and_no_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'admin123',
        ])->assertOk();

        $requestId = $response->headers->get('X-Request-Id');
        $this->assertNotEmpty($requestId);

        $log = $this->logLineFor($requestId);

        $this->assertSame('INFO', $log['level_name']);
        $this->assertStringContainsString('POST /api/auth/login 200', $log['message']);
        $this->assertSame('admin@example.com', $log['context']['input']['email']);
        $this->assertSame('[REDACTED]', $log['context']['input']['password']);
        // Response sukses (2xx) tidak ikut dicatat, jadi token tidak pernah masuk log
        $this->assertArrayNotHasKey('response', $log['context']);
        $this->assertStringNotContainsString($response->json('access_token'), json_encode($log));
        $this->assertNotNull($log['context']['user_id']);
    }

    public function test_unauthenticated_and_unknown_endpoint_logged_as_warning(): void
    {
        $response = $this->getJson('/api/cities')->assertUnauthorized();
        $log = $this->logLineFor($response->headers->get('X-Request-Id'));

        $this->assertSame('WARNING', $log['level_name']);
        $this->assertSame(401, $log['context']['status']);
        $this->assertNull($log['context']['user_id']);
        $this->assertSame('Unauthenticated.', $log['context']['response']['message']);

        // Endpoint yang tidak ada pun tetap tercatat (404)
        $response = $this->getJson('/api/tes')->assertNotFound();
        $log = $this->logLineFor($response->headers->get('X-Request-Id'));

        $this->assertSame('WARNING', $log['level_name']);
        $this->assertSame(404, $log['context']['status']);
        $this->assertSame('Endpoint not found.', $log['context']['response']['message']);
    }

    public function test_sensitive_keys_redacted_case_insensitively_and_nested(): void
    {
        $user = User::where('email', 'admin@example.com')->firstOrFail();
        $headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($user)];

        // Body sengaja tidak lengkap (422) dan membawa key sensitif
        $response = $this->withHeaders($headers)->postJson('/api/cities', [
            'Password' => 'rahasia123',
            'meta' => ['token' => 'abc123', 'note' => 'halo'],
        ])->assertUnprocessable();

        $log = $this->logLineFor($response->headers->get('X-Request-Id'));

        $this->assertSame('[REDACTED]', $log['context']['input']['Password']);
        $this->assertSame('[REDACTED]', $log['context']['input']['meta']['token']);
        $this->assertSame('halo', $log['context']['input']['meta']['note']);
        $this->assertStringNotContainsString('rahasia123', json_encode($log));
        $this->assertStringNotContainsString('abc123', json_encode($log));
    }
}
