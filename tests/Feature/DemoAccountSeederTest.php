<?php

use App\Models\DetailPemesananTenant;
use App\Models\Produk;
use App\Models\ReviewUlasanTenant;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('seeder membuat akun demo fresh per role beserta isinya', function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    $demoIds = array_values(config('mirrorcam.demo_accounts'));

    expect(User::query()->whereIn('id_user_google', $demoIds)->count())->toBe(3)
        ->and(User::query()->where('id_user_google', 'demo-penyewa-001')->first()?->email)->toBe('penyewa@mirrorcam.test')
        ->and(User::query()->where('id_user_google', 'demo-mitra-001')->first()?->email)->toBe('mitra@mirrorcam.test')
        ->and(User::query()->where('id_user_google', 'demo-superadmin-001')->first()?->email)->toBe('superadmin@mirrorcam.test');

    $mitra = User::query()->where('id_user_google', 'demo-mitra-001')->firstOrFail();

    expect($mitra->tenant?->nama_toko)->toBe('Demo Camera Rental')
        ->and($mitra->tenant?->status_mitra)->toBe('verified')
        ->and($mitra->tenant->produks()->count())->toBe(2);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Sari Dewi Lestari')
        ->assertSee('Admin MirrorCam')
        ->assertSee('penyewa@mirrorcam.test');

    Storage::disk('public')->assertExists('ktp/demo-penyewa-ktp.png');
    Storage::disk('public')->assertExists('produk/demo-kamera-x1-1.png');

    expect(Storage::disk('public')->size('ktp/demo-penyewa-ktp.png'))->toBeGreaterThan(1000)
        ->and(Storage::disk('public')->size('produk/demo-kamera-x1-1.png'))->toBeGreaterThan(1000);
});

test('file storage publik tetap bisa diakses lewat route fallback tanpa symlink', function () {
    Storage::fake('public');
    Storage::disk('public')->put('produk/contoh.png', 'isi-gambar');

    $this->get('/storage/produk/contoh.png')->assertOk();
    $this->get('/storage/produk/tidak-ada.png')->assertNotFound();
    $this->get('/storage/../.env')->assertNotFound();
});

test('seeder akun demo aman dijalankan berulang tanpa duplikasi', function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $demoIds = array_values(config('mirrorcam.demo_accounts'));

    expect(User::query()->whereIn('id_user_google', $demoIds)->count())->toBe(3)
        ->and(Tenant::query()->where('nama_toko', 'Demo Camera Rental')->count())->toBe(1)
        ->and(Produk::query()->where('id_tenant', Tenant::query()->where('nama_toko', 'Demo Camera Rental')->firstOrFail()->id_tenant)->count())->toBe(2)
        ->and(DetailPemesananTenant::query()->where('sub_order_eksternal', 'DEMO-ORDER-0001')->count())->toBe(1)
        ->and(ReviewUlasanTenant::query()->count())->toBe(1);
});
