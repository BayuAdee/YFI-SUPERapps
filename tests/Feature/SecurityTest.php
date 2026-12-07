<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

// Uji OWASP API Security Top 10 (2023): sesi dan CORS.
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function me(string $token): int
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/me')->status();
    }

    public function test_token_akun_nonaktif_ditolak(): void
    {
        $u = User::create(['nik' => '80002', 'name' => 'Uji', 'role' => 'user', 'password' => 'awal12345']);
        $token = $u->createToken('web')->plainTextToken;
        $u->update(['active' => false]);   // mis. lewat DB, bukan menu Kelola
        $this->assertSame(401, $this->me($token));
    }

    public function test_token_punya_umur_maksimal_12_jam(): void
    {
        $u = User::create(['nik' => '80003', 'name' => 'Uji', 'role' => 'user', 'password' => 'awal12345']);
        $token = $u->createToken('web');
        PersonalAccessToken::whereKey($token->accessToken->id)->update(['created_at' => now()->subHours(13), 'last_used_at' => now()]);
        $this->assertSame(401, $this->me($token->plainTextToken));
    }

    // API8: tidak ada CORS untuk situs lain (SPA dilayani dari origin yang sama).
    public function test_cors_tidak_mengizinkan_situs_lain(): void
    {
        $this->call('OPTIONS', '/api/login', [], [], [], ['HTTP_ORIGIN' => 'https://evil.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
