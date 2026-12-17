<?php

use App\Models\AccountGoogle;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function dummyLoginAccount(string $role, string $name, string $email): User
{
    $googleId = config('mirrorcam.demo_accounts.'.$role, 'demo-'.$role.'-'.uniqid());

    AccountGoogle::create([
        'id_user_google' => $googleId,
        'email' => $email,
    ]);

    return User::create([
        'id_user_google' => $googleId,
        'role' => $role,
        'nama_lengkap_ktp' => $name,
    ]);
}

function seedDummyRoleAccounts(): array
{
    $customer = dummyLoginAccount('user', 'Penyewa Demo', 'penyewa@mirrorcam.test');
    $mitra = dummyLoginAccount('mitra', 'Mitra Demo', 'mitra@mirrorcam.test');
    $superadmin = dummyLoginAccount('superadmin', 'Admin Demo', 'admin@mirrorcam.test');

    Tenant::create([
        'google_id_token' => $mitra->id_user_google,
        'id_akun_pemilik' => $mitra->id_akun,
        'nama_toko' => 'Gallery Demo',
        'bio_deskripsi' => 'Toko demo.',
        'whatsapp_resmi' => '081234567890',
        'nama_penanggungjawab' => $mitra->nama_lengkap_ktp,
        'jabatan_penanggungjawab' => 'Owner',
        'email_resmi' => 'mitra@mirrorcam.test',
        'alamat_toko' => 'Jl. Demo No. 1',
        'status_mitra' => 'verified',
    ]);

    return [$customer, $mitra, $superadmin];
}

test('halaman login menampilkan tombol google dan daftar akun dummy tiap role tanpa redirect otomatis', function () {
    [$customer, $mitra, $superadmin] = seedDummyRoleAccounts();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk ke Akun')
        ->assertSee('Lanjutkan dengan Google')
        ->assertSee(route('google.redirect'))
        ->assertSee('Akun Demo')
        ->assertSee('Penyewa Demo')
        ->assertSee('penyewa@mirrorcam.test')
        ->assertSee('Mitra Demo')
        ->assertSee('mitra@mirrorcam.test')
        ->assertSee('Gallery Demo')
        ->assertSee('Admin Demo')
        ->assertSee('admin@mirrorcam.test')
        ->assertSee(route('login.demo'));
});

test('klik akun dummy login dan diarahkan sesuai role', function (string $role, string $expectedRoute) {
    $accounts = seedDummyRoleAccounts();
    $target = collect($accounts)->firstWhere('role', $role);

    $this->post(route('login.demo'), ['id_akun' => $target->id_akun])
        ->assertRedirect(route($expectedRoute));

    $this->assertAuthenticatedAs($target);
})->with([
    ['user', 'dashboard'],
    ['mitra', 'mitra.dashboard'],
    ['superadmin', 'superadmin.dashboard'],
]);

test('login demo menolak id akun yang tidak ada atau bukan akun dummy role', function () {
    $deleted = dummyLoginAccount('user', 'Bukan Dummy', 'bukan@mirrorcam.test');
    $deleted->delete();

    $this->post(route('login.demo'), ['id_akun' => $deleted->id_akun])->assertNotFound();
    $this->post(route('login.demo'), ['id_akun' => 999999])->assertNotFound();

    $this->assertGuest();
});

test('akun google asli tidak ikut tampil dan tidak bisa dipakai login demo', function () {
    seedDummyRoleAccounts();

    $real = AccountGoogle::create([
        'id_user_google' => 'google-asli-penyewa',
        'email' => 'akun.asli@example.com',
    ]);

    $realUser = User::create([
        'id_user_google' => $real->id_user_google,
        'role' => 'user',
        'nama_lengkap_ktp' => 'Pengguna Asli',
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('penyewa@mirrorcam.test')
        ->assertDontSee('akun.asli@example.com')
        ->assertDontSee('Pengguna Asli');

    $this->post(route('login.demo'), ['id_akun' => $realUser->id_akun])->assertNotFound();
    $this->assertGuest();
});

test('daftar akun demo disembunyikan dan route demo nonaktif saat fitur dimatikan', function () {
    seedDummyRoleAccounts();
    config()->set('mirrorcam.demo_login', false);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Lanjutkan dengan Google')
        ->assertDontSee('Akun Demo')
        ->assertDontSee('penyewa@mirrorcam.test');

    $user = User::where('role', 'user')->firstOrFail();

    $this->post(route('login.demo'), ['id_akun' => $user->id_akun])->assertNotFound();
    $this->assertGuest();
});

test('pengguna yang sudah login diarahkan ulang dari halaman login sesuai rolenya', function () {
    $mitra = dummyLoginAccount('mitra', 'Mitra Login', 'mitra-login@mirrorcam.test');

    $this->actingAs($mitra)
        ->get(route('login'))
        ->assertRedirect(route('mitra.dashboard'));
});
