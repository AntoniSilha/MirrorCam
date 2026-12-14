<?php

use App\Models\AccountGoogle;
use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function verificationGateUser(): User
{
    $googleId = 'google-gate-'.uniqid();

    AccountGoogle::create([
        'id_user_google' => $googleId,
        'email' => 'gate-'.uniqid().'@mirrorcam.test',
    ]);

    return User::create([
        'id_user_google' => $googleId,
        'role' => 'mitra',
        'nama_lengkap_ktp' => 'Mitra Gate',
        'nik_ktp' => (string) random_int(1000000000000000, 9999999999999999),
        'no_whatsapp' => '081234567890',
        'foto_ktp' => 'ktp/'.uniqid().'.jpg',
    ]);
}

function verificationGateTenant(User $owner, string $status): Tenant
{
    return Tenant::create([
        'google_id_token' => $owner->id_user_google,
        'id_akun_pemilik' => $owner->id_akun,
        'nama_toko' => 'Toko Gate '.uniqid(),
        'bio_deskripsi' => 'Tenant untuk pengujian verifikasi.',
        'whatsapp_resmi' => '081298765432',
        'nama_penanggungjawab' => 'PIC Gate',
        'jabatan_penanggungjawab' => 'Owner',
        'email_resmi' => 'gate-'.uniqid().'@mirrorcam.test',
        'alamat_toko' => 'Jl. Verifikasi No. 1, Jakarta',
        'status_mitra' => $status,
    ]);
}

function verificationGateCategory(): KategoriProduk
{
    return KategoriProduk::firstOrCreate(
        ['id_kategori' => 1],
        ['nama_kategori' => 'Kamera Cinema & Mirrorless']
    );
}

function verificationGatePayload(KategoriProduk $category): array
{
    return [
        'nama_produk' => 'Kamera Uji Verifikasi',
        'id_kategori' => (string) $category->id_kategori,
        'total_stock_unit' => '2',
        'deskripsi_lengkap' => 'Produk untuk pengujian gerbang verifikasi.',
        'durasi_terpilih' => ['1_hari'],
        'harga_durasi' => ['1_hari' => '150000'],
    ];
}

test('tenant belum terverifikasi tidak bisa membuka modal produk', function () {
    $owner = verificationGateUser();
    verificationGateTenant($owner, 'noverified');

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->assertSee('Menunggu Verifikasi Superadmin')
        ->assertSee('cursor-not-allowed', false)
        ->call('openProductModal')
        ->assertSet('showProductModal', false)
        ->assertHasErrors('nama_produk');
});

test('tenant belum terverifikasi tidak bisa menyimpan produk lewat request langsung', function () {
    $owner = verificationGateUser();
    $tenant = verificationGateTenant($owner, 'noverified');
    $category = verificationGateCategory();

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->call('saveProduct')
        ->set(verificationGatePayload($category))
        ->call('saveProduct')
        ->assertHasErrors('nama_produk')
        ->assertSet('showProductModal', false);

    expect(Produk::query()->where('id_tenant', $tenant->id_tenant)->exists())->toBeFalse();
});

test('tenant terverifikasi tetap bisa menambah produk', function () {
    $owner = verificationGateUser();
    $tenant = verificationGateTenant($owner, 'verified');
    $category = verificationGateCategory();

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->assertDontSee('Menunggu Verifikasi Superadmin')
        ->call('openProductModal')
        ->assertSet('showProductModal', true)
        ->set(verificationGatePayload($category))
        ->call('saveProduct')
        ->assertHasNoErrors()
        ->assertSet('showProductModal', false);

    expect(Produk::query()->where('id_tenant', $tenant->id_tenant)->where('nama_produk', 'Kamera Uji Verifikasi')->exists())->toBeTrue();
});
