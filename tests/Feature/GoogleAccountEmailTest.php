<?php

use App\Models\AccountGoogle;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('email user dibaca dari akun google yang tersinkron', function () {
    AccountGoogle::create([
        'id_user_google' => 'google-email-1',
        'email' => 'penyewa@example.com',
    ]);

    $user = User::create([
        'id_user_google' => 'google-email-1',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Penyewa Contoh',
    ]);

    expect($user->fresh()->email)->toBe('penyewa@example.com');
});

test('halaman pendaftaran mitra menampilkan email google yang terdaftar', function () {
    AccountGoogle::create([
        'id_user_google' => 'google-email-2',
        'email' => 'rental.gallery@gmail.com',
    ]);

    $user = User::create([
        'id_user_google' => 'google-email-2',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Pemilik Gallery',
    ]);

    $this->actingAs($user)
        ->get(route('register.mitra'))
        ->assertOk()
        ->assertSee('rental.gallery@gmail.com')
        ->assertDontSee('rental.galery@gmail.com');
});

test('halaman pendaftaran mitra tidak menampilkan email palsu', function () {
    $user = User::create([
        'id_user_google' => 'google-email-3',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Pemilik Tanpa Email',
    ]);

    $this->actingAs($user)
        ->get(route('register.mitra'))
        ->assertOk()
        ->assertSee('Belum tersinkron')
        ->assertDontSee('rental.galery@gmail.com');
});

test('pendaftaran mitra menyimpan email google yang tersinkron sebagai email resmi', function () {
    Storage::fake('public');

    AccountGoogle::create([
        'id_user_google' => 'google-mitra-1',
        'email' => 'antonisilha@gmail.com',
    ]);

    $user = User::create([
        'id_user_google' => 'google-mitra-1',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Antoni Silha',
    ]);

    $this->actingAs($user)
        ->post(route('register.mitra.store'), mitraRegistrationPayload())
        ->assertRedirect(route('mitra.dashboard'));

    $tenant = Tenant::query()->where('id_akun_pemilik', $user->id_akun)->first();

    expect($tenant)->not->toBeNull()
        ->and($tenant->email_resmi)->toBe('antonisilha@gmail.com');
});

test('pendaftaran mitra memberi pesan jelas saat email belum tersinkron', function () {
    Storage::fake('public');

    $user = User::create([
        'id_user_google' => 'google-mitra-2',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Pemilik Tanpa Email',
    ]);

    $this->actingAs($user)
        ->from(route('register.mitra'))
        ->post(route('register.mitra.store'), mitraRegistrationPayload())
        ->assertRedirect(route('register.mitra'))
        ->assertSessionHasErrors('account');

    expect(Tenant::query()->where('id_akun_pemilik', $user->id_akun)->exists())->toBeFalse();
});

function mitraRegistrationPayload(): array
{
    return [
        'nama_toko' => 'Gallery Rental',
        'alamat_lengkap' => 'Jl. Merdeka No. 1',
        'kota_operasional' => 'Bandung',
        'whatsapp_toko' => '081234567890',
        'hari_operasional' => 'Senin - Sabtu',
        'jam_buka' => '08:00',
        'jam_tutup' => '20:00',
        'nama_pengelola' => 'Antoni Silha',
        'nik' => '3510121611060002',
        'jabatan_pengelola' => 'Pemilik',
        'foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 900, 600),
        'bank_name' => 'BCA',
        'nomor_rekening' => '1234567890',
        'nama_pemilik_rekening' => 'Antoni Silha',
        'terms' => 'on',
    ];
}
