<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

// Sesi habis bila token tidak dipakai 60 menit (aturan sama di Safety, Patrol, Security).
class SesiTest extends TestCase
{
    use RefreshDatabase;

    private function me(string $token): int
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/me')->status();
    }

    public function test_token_idle_lebih_dari_60_menit_ditolak(): void
    {
        $u = User::create(['nik' => '70001', 'name' => 'Sesi', 'password' => 'x']);
        $token = $u->createToken('web');
        $this->assertSame(200, $this->me($token->plainTextToken));

        PersonalAccessToken::whereKey($token->accessToken->id)->update(['last_used_at' => now()->subMinutes(59)]);
        $this->assertSame(200, $this->me($token->plainTextToken));

        PersonalAccessToken::whereKey($token->accessToken->id)->update(['last_used_at' => now()->subMinutes(61)]);
        $this->assertSame(401, $this->me($token->plainTextToken));
    }

    public function test_token_belum_pernah_dipakai_dihitung_dari_dibuat(): void
    {
        $u = User::create(['nik' => '70002', 'name' => 'Sesi', 'password' => 'x']);
        $token = $u->createToken('web');
        PersonalAccessToken::whereKey($token->accessToken->id)->update(['created_at' => now()->subMinutes(61)]);
        $this->assertSame(401, $this->me($token->plainTextToken));
    }
}
