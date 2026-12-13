<?php

use App\Models\AccountGoogle;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('akun user tanpa foto memakai inisial nama pengguna', function () {
    $user = User::create([
        'role' => 'user',
        'nama_lengkap_ktp' => 'Budi Santoso',
    ]);

    expect($user->avatar_url)->toBeNull()
        ->and($user->initials())->toBe('BS');
});

test('akun mitra tanpa logo memakai inisial nama toko', function () {
    $google = AccountGoogle::create([
        'id_user_google' => 'google-mitra-test',
        'email' => 'mitra@mirrorcam.test',
    ]);

    $mitra = User::create([
        'id_user_google' => $google->id_user_google,
        'role' => 'mitra',
        'nama_lengkap_ktp' => 'Budi Santoso',
    ]);

    Tenant::create([
        'google_id_token' => $google->id_user_google,
        'id_akun_pemilik' => $mitra->id_akun,
        'nama_toko' => 'Indonesia Gallery',
        'whatsapp_resmi' => '081234567890',
        'nama_penanggungjawab' => 'Budi Santoso',
        'jabatan_penanggungjawab' => 'Owner',
        'email_resmi' => 'mitra@mirrorcam.test',
        'alamat_toko' => 'Jl. Sudirman No. 12, Jakarta',
        'status_mitra' => 'verified',
    ]);

    $mitra->refresh();

    expect($mitra->avatar_url)->toBeNull()
        ->and($mitra->initials())->toBe('IG');
});

test('sidebar mitra menampilkan inisial toko saat logo belum diunggah', function () {
    $html = view('pages.mitra.partials.sidebar', [
        'sidebarOpen' => true,
        'section' => 'ringkasan',
        'currentLogoUrl' => null,
        'tenant' => [
            'nama_toko' => 'Indonesia Gallery',
            'inisial' => 'IG',
            'logo' => null,
        ],
    ])->render();

    expect($html)->toContain('IG')
        ->not->toContain('photo-1534528741775');
});
