<?php

use App\Models\AccountGoogle;
use App\Models\DetailPemesananTenant;
use App\Models\DurasiProduk;
use App\Models\GaleriFotoProduk;
use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VerifikasiKtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function deletionUser(): User
{
    $googleId = 'google-delete-'.uniqid();

    AccountGoogle::create([
        'id_user_google' => $googleId,
        'email' => 'delete-'.uniqid().'@mirrorcam.test',
    ]);

    return User::create([
        'id_user_google' => $googleId,
        'role' => 'mitra',
        'nama_lengkap_ktp' => 'Mitra Hapus',
        'nik_ktp' => (string) random_int(1000000000000000, 9999999999999999),
        'no_whatsapp' => '081234567890',
        'foto_ktp' => 'ktp/'.uniqid().'.jpg',
    ]);
}

function deletionTenant(User $owner): Tenant
{
    return Tenant::create([
        'google_id_token' => $owner->id_user_google,
        'id_akun_pemilik' => $owner->id_akun,
        'nama_toko' => 'Toko Hapus '.uniqid(),
        'bio_deskripsi' => 'Tenant untuk pengujian hapus produk.',
        'whatsapp_resmi' => '081298765432',
        'nama_penanggungjawab' => 'PIC Hapus',
        'jabatan_penanggungjawab' => 'Owner',
        'email_resmi' => 'hapus-'.uniqid().'@mirrorcam.test',
        'alamat_toko' => 'Jl. Hapus No. 1, Jakarta',
        'status_mitra' => 'verified',
    ]);
}

function deletionProduct(Tenant $tenant, string $nama = 'Kamera Hapus'): Produk
{
    $category = KategoriProduk::firstOrCreate(
        ['id_kategori' => 1],
        ['nama_kategori' => 'Kamera Cinema & Mirrorless']
    );

    $product = Produk::create([
        'id_tenant' => $tenant->id_tenant,
        'id_kategori' => $category->id_kategori,
        'nama_produk' => $nama,
        'deskripsi_lengkap' => 'Produk untuk pengujian hapus.',
        'total_stock_unit' => 2,
    ]);

    DurasiProduk::create([
        'id_produk' => $product->id_produk,
        'durasi' => '1_hari',
        'nama_durasi' => '1 Hari',
        'harga' => 150000,
    ]);

    GaleriFotoProduk::create([
        'id_produk' => $product->id_produk,
        'url_foto_produk' => 'produk/uji-hapus.jpg',
    ]);

    return $product;
}

test('tombol hapus membuka popup konfirmasi dan batal tidak menghapus produk', function () {
    $owner = deletionUser();
    $tenant = deletionTenant($owner);
    $product = deletionProduct($tenant, 'Kamera Konfirmasi');

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->call('requestDeleteProduct', $product->id_produk)
        ->assertSet('showDeleteProductModal', true)
        ->assertSet('deletingProductId', $product->id_produk)
        ->assertSet('deletingProductName', 'Kamera Konfirmasi')
        ->assertSee('Hapus Produk?')
        ->call('cancelDeleteProduct')
        ->assertSet('showDeleteProductModal', false)
        ->assertSet('deletingProductId', null);

    expect(Produk::query()->whereKey($product->id_produk)->exists())->toBeTrue();
});

test('konfirmasi popup menghapus produk yang dipilih tanpa argumen', function () {
    $owner = deletionUser();
    $tenant = deletionTenant($owner);
    $product = deletionProduct($tenant, 'Kamera Popup');

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->call('requestDeleteProduct', $product->id_produk)
        ->call('deleteProduct')
        ->assertSet('showDeleteProductModal', false)
        ->assertHasNoErrors();

    expect(Produk::query()->whereKey($product->id_produk)->exists())->toBeFalse();
});

test('mitra dapat menghapus produk miliknya beserta durasi galeri dan filenya', function () {
    Storage::fake('public');
    Storage::disk('public')->put('produk/uji-hapus.jpg', 'dummy');

    $owner = deletionUser();
    $tenant = deletionTenant($owner);
    $product = deletionProduct($tenant);

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->call('deleteProduct', $product->id_produk)
        ->assertHasNoErrors();

    expect(Produk::query()->whereKey($product->id_produk)->exists())->toBeFalse()
        ->and(DurasiProduk::query()->where('id_produk', $product->id_produk)->exists())->toBeFalse()
        ->and(GaleriFotoProduk::query()->where('id_produk', $product->id_produk)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists('produk/uji-hapus.jpg'))->toBeFalse();
});

test('mitra tidak dapat menghapus produk milik tenant lain', function () {
    $owner = deletionUser();
    deletionTenant($owner);

    $otherOwner = deletionUser();
    $otherTenant = deletionTenant($otherOwner);
    $otherProduct = deletionProduct($otherTenant, 'Kamera Tenant Lain');

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->call('deleteProduct', $otherProduct->id_produk)
        ->assertHasErrors('delete_product');

    expect(Produk::query()->whereKey($otherProduct->id_produk)->exists())->toBeTrue();
});

test('produk yang sudah memiliki riwayat pesanan tidak bisa dihapus', function () {
    $owner = deletionUser();
    $tenant = deletionTenant($owner);
    $product = deletionProduct($tenant);

    $ktp = VerifikasiKtp::create([
        'id_akun' => $owner->id_akun,
        'nik_ktp' => $owner->nik_ktp,
        'url_foto_ktp' => $owner->foto_ktp,
        'status_verifikasi' => 'Terverifikasi',
    ]);

    DetailPemesananTenant::create([
        'sub_order_eksternal' => 'MC-DEL-'.uniqid(),
        'id_tenant' => $tenant->id_tenant,
        'id_produk' => $product->id_produk,
        'id_ktp' => $ktp->id_ktp,
        'url_foto_ktp' => 'ktp/uji.jpg',
        'waktu_ambil_booking' => now()->addDay(),
        'waktu_kembali_booking' => now()->addDays(2),
        'durasi_sewa_hari' => 1,
        'harga_sewa_booking' => 150000,
        'total_harga' => 150000,
        'status_sewa' => 'Booking Aktif',
    ]);

    Livewire::actingAs($owner)
        ->test('pages::mitra.dashboard')
        ->call('deleteProduct', $product->id_produk)
        ->assertHasErrors('delete_product');

    expect(Produk::query()->whereKey($product->id_produk)->exists())->toBeTrue();
});
