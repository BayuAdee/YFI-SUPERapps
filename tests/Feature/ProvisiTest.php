<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Sistem tujuan (Safety Security) mendaftarkan akun barunya ke portal, ditandatangani kunci SSO sistem itu.
class ProvisiTest extends TestCase
{
    use RefreshDatabase;

    const KUNCI = 'kunci-uji-security-minimal-32-karakter-x';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sistem.security.secret' => self::KUNCI]);
    }

    private function kirim(array $data, ?string $kunci = self::KUNCI, string $kode = 'security', string $method = 'POST')
    {
        $body = json_encode($data + ['ts' => time()]);

        return $this->call($method, "/api/provisi/$kode", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, (string) $kunci),
        ], $body);
    }

    public function test_akun_baru_dibuat_sebagai_user_dengan_akses_security(): void
    {
        $this->kirim(['nik' => ' 7001 ', 'name' => 'Petugas Satu', 'password' => 'rahasia123'])
            ->assertOk()->assertExactJson(['baru' => true]);

        $u = User::where('nik', '7001')->firstOrFail();
        $this->assertSame(['Petugas Satu', 'user', true], [$u->name, $u->role, $u->active]);
        $this->assertTrue(Hash::check('rahasia123', $u->password));
        $this->assertTrue(DB::table('akses')->where(['nik' => '7001', 'sistem' => 'security'])->exists());

        // Bisa langsung login ke portal.
        $this->postJson('/api/login', ['nik' => '7001', 'password' => 'rahasia123'])->assertOk();
    }

    public function test_nik_yang_sudah_ada_hanya_dicentang_aksesnya(): void
    {
        $lama = User::create(['nik' => '7002', 'name' => 'Nama Lama', 'role' => 'admin', 'password' => 'passwordlama']);

        $this->kirim(['nik' => '7002', 'name' => 'Nama Baru', 'password' => ''])
            ->assertOk()->assertExactJson(['baru' => false]);

        $lama->refresh();
        $this->assertSame(['Nama Lama', 'admin'], [$lama->name, $lama->role]);
        $this->assertTrue(Hash::check('passwordlama', $lama->password));
        $this->assertTrue(DB::table('akses')->where(['nik' => '7002', 'sistem' => 'security'])->exists());
    }

    public function test_akun_baru_tanpa_password_cukup_ditolak(): void
    {
        $this->kirim(['nik' => '7003', 'name' => 'X', 'password' => 'pendek'])
            ->assertStatus(422)->assertJson(['message' => 'Password portal minimal 8 karakter.']);
        $this->assertFalse(User::where('nik', '7003')->exists());
    }

    public function test_tanda_tangan_salah_atau_sistem_tak_dikenal_ditolak(): void
    {
        $data = ['nik' => '7004', 'name' => 'X', 'password' => 'rahasia123'];
        $this->kirim($data, 'kunci-palsu-minimal-32-karakter-xxxxxxxxx')->assertStatus(401);
        $this->kirim($data, self::KUNCI, 'tidakada')->assertStatus(401);

        config(['sistem.security.secret' => '']);   // kunci belum diisi: jangan pernah diterima
        $this->kirim($data, '')->assertStatus(401);

        $this->assertFalse(User::where('nik', '7004')->exists());
    }

    public function test_ubah_nama_dan_nonaktif_dari_security(): void
    {
        $u = User::create(['nik' => '7101', 'name' => 'Lama', 'password' => 'rahasia123']);
        $u->createToken('web');

        $this->kirim(['nik' => '7101', 'name' => 'Baru'], self::KUNCI, 'security', 'PATCH')->assertOk()->assertExactJson(['ada' => true]);
        $this->assertSame('Baru', $u->fresh()->name);

        // Nonaktif: tidak bisa login lagi, sesi yang berjalan ikut putus.
        $this->kirim(['nik' => '7101', 'active' => false], self::KUNCI, 'security', 'PATCH')->assertOk();
        $this->assertFalse($u->fresh()->active);
        $this->assertSame(0, $u->tokens()->count());

        $this->kirim(['nik' => '7101', 'active' => true], self::KUNCI, 'security', 'PATCH')->assertOk();
        $this->assertTrue($u->fresh()->active);
    }

    public function test_ubah_dari_security_tidak_menyentuh_admin_portal_dan_nik_tak_dikenal(): void
    {
        $admin = User::create(['nik' => '7102', 'name' => 'Admin Portal', 'role' => 'superadmin', 'password' => 'rahasia123']);

        $this->kirim(['nik' => '7102', 'active' => false], self::KUNCI, 'security', 'PATCH')->assertStatus(422);
        $this->assertTrue($admin->fresh()->active);

        // NIK yang tidak ada di portal: tidak ada yang perlu disamakan.
        $this->kirim(['nik' => '7199', 'name' => 'X'], self::KUNCI, 'security', 'PATCH')->assertOk()->assertExactJson(['ada' => false]);

        $this->kirim(['nik' => '7102', 'name' => 'X'], 'kunci-palsu-minimal-32-karakter-xxxxxxxxx', 'security', 'PATCH')->assertStatus(401);
        $this->assertSame('Admin Portal', $admin->fresh()->name);
    }

    public function test_permintaan_kedaluwarsa_ditolak(): void
    {
        $body = json_encode(['nik' => '7005', 'name' => 'X', 'password' => 'rahasia123', 'ts' => time() - 600]);
        $this->call('POST', '/api/provisi/security', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, self::KUNCI),
        ], $body)->assertStatus(401);
        $this->assertFalse(User::where('nik', '7005')->exists());
    }

    // OWASP API2: permintaan yang tertangkap tidak bisa dikirim ulang dalam jendela 120 detik.
    public function test_permintaan_yang_sama_tidak_bisa_diulang(): void
    {
        User::create(['nik' => '7006', 'name' => 'Lama', 'role' => 'user', 'password' => 'rahasia123']);
        $body = json_encode(['nik' => '7006', 'active' => false, 'ts' => time()]);
        $kirim = fn () => $this->call('PATCH', '/api/provisi/security', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, self::KUNCI),
        ], $body);

        $kirim()->assertOk();
        $kirim()->assertStatus(422)->assertJsonPath('message', 'Permintaan yang sama baru saja diproses. Coba lagi.');
    }
}
