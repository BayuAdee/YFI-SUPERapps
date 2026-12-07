<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SistemController extends Controller
{
    // Card di Beranda: hanya sistem yang dicentang untuk akun ini.
    public function index(Request $r)
    {
        $kode = DB::table('akses')->where('nik', $r->user()->nik)->pluck('sistem')->all();

        return collect(config('sistem'))->only($kode)
            ->map(fn ($s, $k) => ['kode' => $k, 'nama' => $s['nama'], 'ket' => $s['ket']])->values();
    }

    // Tiket SSO dibuat di server (kunci rahasia tidak pernah sampai ke browser). Format HARUS sama dengan
    // systeminformasisafetypatrol/backend/app/SsoTicket.php: B . "." . hex(HMAC-SHA256(B, kunci)), B = base64url("nik|exp").
    public function sso(Request $r, string $kode)
    {
        $u = $r->user();
        $s = config('sistem')[$kode] ?? null;
        abort_unless($s && $u->active && DB::table('akses')->where(['nik' => $u->nik, 'sistem' => $kode])->exists(),
            403, 'Anda tidak punya akses ke sistem ini.');
        abort_if(strlen((string) $s['secret']) < 32, 503, 'SSO sistem ini belum dikonfigurasi. Hubungi superadmin.');

        $b = rtrim(strtr(base64_encode($u->nik.'|'.(time() + 60)), '+/', '-_'), '=');

        // Tiket setelah "#": tidak terkirim ke server tujuan dan tidak tercatat di log.
        return ['url' => rtrim($s['url'], '/').'/sso#tiket='.$b.'.'.hash_hmac('sha256', $b, $s['secret'])];
    }

    // Sistem tujuan (mis. Safety Security) mendaftarkan akun yang baru dibuat di sana, supaya bisa login di portal.
    // Akun baru selalu peran "user". NIK yang sudah ada tidak diubah sama sekali: hanya aksesnya dicentang.
    public function provisi(Request $r, string $kode)
    {
        $this->cekTandaTangan($r, $kode);
        $nik = trim((string) $r->input('nik'));
        $baru = DB::transaction(function () use ($r, $nik, $kode) {
            $baru = ! User::where('nik', $nik)->exists();
            if ($baru) {
                abort_if(mb_strlen((string) $r->input('password')) < 8, 422, 'Password portal minimal 8 karakter.');
                User::create(['nik' => $nik, 'name' => trim((string) $r->input('name')), 'role' => 'user', 'password' => (string) $r->input('password')]);
            }
            DB::table('akses')->insertOrIgnore(['nik' => $nik, 'sistem' => $kode]);

            return $baru;
        });

        return ['baru' => $baru];
    }

    // Nama / status aktif yang diubah di sistem tujuan ikut diubah di sini. Hanya akun peran "user":
    // admin & superadmin portal tetap dikelola di menu Kelola (sistem tujuan tidak boleh mengunci admin portal).
    public function provisiUbah(Request $r, string $kode)
    {
        $this->cekTandaTangan($r, $kode);
        $d = $r->validate(['name' => 'sometimes|required|string|max:100', 'active' => 'sometimes|boolean']);

        $u = User::where('nik', trim((string) $r->input('nik')))->first();
        if (! $u) {
            return ['ada' => false];   // belum punya akun portal: tidak ada yang perlu disamakan
        }
        abort_if($u->role !== 'user', 422, 'Akun ini admin portal: ubah nama/status lewat menu Kelola portal.');

        $u->update($d);
        if (! $u->active) {
            $u->tokens()->delete();   // nonaktif: sesi portal yang sedang berjalan ikut putus
        }

        return ['ada' => true];
    }

    // Isi permintaan ditandatangani HMAC-SHA256 dengan kunci SSO sistem itu (header X-Signature), berlaku 2 menit.
    private function cekTandaTangan(Request $r, string $kode): void
    {
        $kunci = (string) (config('sistem')[$kode]['secret'] ?? '');
        abort_unless(strlen($kunci) >= 32 && hash_equals(hash_hmac('sha256', $r->getContent(), $kunci), (string) $r->header('X-Signature'))
            && abs(time() - (int) $r->input('ts')) <= 120, 401, 'Permintaan sinkron akun tidak sah.');
        // Sekali pakai: permintaan yang tertangkap tidak bisa dikirim ulang selama masih dalam jendela 120 detik.
        // 422 (bukan 401) agar Security meneruskan pesannya apa adanya, mis. saat tombol ditekan dua kali.
        abort_unless(Cache::add('provisi:'.$r->header('X-Signature'), true, 241), 422, 'Permintaan yang sama baru saja diproses. Coba lagi.');
    }
}
