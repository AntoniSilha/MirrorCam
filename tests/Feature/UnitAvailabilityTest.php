<?php

use App\Models\AccountGoogle;
use App\Models\Booking;
use App\Models\DetailPemesananTenant;
use App\Models\DurasiProduk;
use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VerifikasiKtp;
use App\Services\Mitra\OrderChecklistService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function createAvailabilityTestEnvironment(int $stock = 1): array
{
    $googleMitra = AccountGoogle::create([
        'id_user_google' => 'google_mitra_avail_'.uniqid(),
        'email' => 'mitra_avail_'.uniqid().'@example.com',
    ]);

    $userMitra = User::create([
        'id_user_google' => $googleMitra->id_user_google,
        'role' => 'mitra',
        'nama_lengkap_ktp' => 'Owner Mitra Avail',
        'no_whatsapp' => '081234567890',
    ]);

    $tenant = Tenant::create([
        'google_id_token' => $googleMitra->id_user_google,
        'id_akun_pemilik' => $userMitra->id_akun,
        'nama_toko' => 'Tenant Kamera Avail',
        'bio_deskripsi' => 'Rental kamera resmi',
        'whatsapp_resmi' => '081234567890',
        'nama_penanggungjawab' => 'Penanggung Jawab',
        'jabatan_penanggungjawab' => 'Owner',
        'email_resmi' => 'tenant_avail_'.uniqid().'@example.com',
        'alamat_toko' => 'Jl. Kamera No. 1, Jakarta',
        'status_mitra' => 'verified',
    ]);

    $kategori = KategoriProduk::first() ?? KategoriProduk::create([
        'nama_kategori' => 'Kamera Cinema',
    ]);

    $produk = Produk::create([
        'id_tenant' => $tenant->id_tenant,
        'id_kategori' => $kategori->id_kategori,
        'nama_produk' => 'Sony FX3 Cinema Kit',
        'deskripsi_lengkap' => 'Cinema line camera kit',
        'total_stock_unit' => $stock,
    ]);

    DurasiProduk::create([
        'id_produk' => $produk->id_produk,
        'durasi' => '1_hari',
        'nama_durasi' => '1 Hari',
        'harga' => 500000,
    ]);

    $googleCustomer = AccountGoogle::create([
        'id_user_google' => 'google_cust_avail_'.uniqid(),
        'email' => 'cust_avail_'.uniqid().'@example.com',
    ]);

    $userCustomer = User::create([
        'id_user_google' => $googleCustomer->id_user_google,
        'role' => 'user',
        'nama_lengkap_ktp' => 'Pelanggan Avail',
        'no_whatsapp' => '089876543210',
    ]);

    $ktp = VerifikasiKtp::create([
        'id_akun' => $userCustomer->id_akun,
        'nik_ktp' => '3201234567899999',
        'url_foto_ktp' => 'https://example.com/ktp_avail.jpg',
        'status_verifikasi' => 'terverifikasi',
        'waktu_verifikasi' => Carbon::now(),
    ]);

    return [
        'mitra' => $userMitra,
        'tenant' => $tenant,
        'produk' => $produk,
        'customer' => $userCustomer,
        'ktp' => $ktp,
    ];
}

test('unit is available when stock > 0 and no active bookings exist', function () {
    $env = createAvailabilityTestEnvironment(1);
    $produk = $env['produk'];

    expect($produk->isAvailable())->toBeTrue()
        ->and($produk->getAvailableStock())->toBe(1);
});

test('unit becomes unavailable when an active booking overlaps with rental dates', function () {
    $env = createAvailabilityTestEnvironment(1);
    $produk = $env['produk'];

    $now = Carbon::now();
    DetailPemesananTenant::create([
        'sub_order_eksternal' => 'MC-TEST-ACTIVE-01',
        'id_tenant' => $env['tenant']->id_tenant,
        'id_produk' => $produk->id_produk,
        'id_ktp' => $env['ktp']->id_ktp,
        'url_foto_ktp' => $env['ktp']->url_foto_ktp,
        'waktu_ambil_booking' => $now,
        'waktu_kembali_booking' => $now->copy()->addDays(2),
        'durasi_sewa_hari' => 2,
        'harga_sewa_booking' => 500000,
        'total_harga' => 1000000,
        'status_harga' => 'Lunas',
        'status_sewa' => 'sedang disewa',
    ]);

    // Same date range -> should NOT be available
    expect($produk->isAvailable($now, $now->copy()->addDays(2)))->toBeFalse()
        ->and($produk->getAvailableStock($now, $now->copy()->addDays(2)))->toBe(0);

    // Completely future non-overlapping range -> should be available
    $futureStart = $now->copy()->addDays(5);
    $futureEnd = $now->copy()->addDays(7);
    expect($produk->isAvailable($futureStart, $futureEnd))->toBeTrue()
        ->and($produk->getAvailableStock($futureStart, $futureEnd))->toBe(1);
});

test('end-to-end: unit returns to available after mitra confirms return (UC-13)', function () {
    $env = createAvailabilityTestEnvironment(1);
    $produk = $env['produk'];
    $service = app(OrderChecklistService::class);

    $now = Carbon::now();
    $booking = DetailPemesananTenant::create([
        'sub_order_eksternal' => 'MC-E2E-RETURN-01',
        'id_tenant' => $env['tenant']->id_tenant,
        'id_produk' => $produk->id_produk,
        'id_ktp' => $env['ktp']->id_ktp,
        'url_foto_ktp' => $env['ktp']->url_foto_ktp,
        'waktu_ambil_booking' => $now,
        'waktu_kembali_booking' => $now->copy()->addDays(2),
        'durasi_sewa_hari' => 2,
        'harga_sewa_booking' => 500000,
        'total_harga' => 1000000,
        'status_harga' => 'Lunas',
        'is_payment_verified' => true,
        'status_sewa' => 'sedang disewa',
    ]);

    // Unit is currently in use -> not available
    expect($produk->isAvailable())->toBeFalse();

    // Customer trying to add unavailable unit to cart fails with validation error
    $cartResponse = $this->actingAs($env['customer'])->post(route('keranjang.add'), [
        'id_produk' => $produk->id_produk,
        'durasi_kode' => '1_hari',
        'durasi_label' => 'Durasi sewa: 1 Hari',
    ]);
    $cartResponse->assertSessionHasErrors('id_produk');

    // Mitra completes return (Tahap 3 UC-13)
    $service->confirmReturn($env['mitra'], $booking->id_pemesanan, [
        'kondisi_fisik_akhir_ok' => true,
        'kondisi_kerusakan' => 'baik',
    ]);

    $booking->refresh();
    expect($booking->status_sewa)->toBe('selesai')
        ->and($booking->actual_returned_at)->not->toBeNull();

    // Unit IMMEDIATELY becomes available again!
    expect($produk->isAvailable())->toBeTrue()
        ->and($produk->getAvailableStock())->toBe(1);

    // Customer can now successfully add to cart and book!
    $cartSuccessResponse = $this->actingAs($env['customer'])->post(route('keranjang.add'), [
        'id_produk' => $produk->id_produk,
        'durasi_kode' => '1_hari',
        'durasi_label' => 'Durasi sewa: 1 Hari',
    ]);
    $cartSuccessResponse->assertRedirect(route('keranjang.index'))
        ->assertSessionHas('success');
});

test('parent booking is synchronized to selesai when sub-orders are completed', function () {
    if (! Schema::hasTable('bookings')) {
        Schema::create('bookings', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('product_name')->nullable();
            $table->string('gear_image')->nullable();
            $table->string('status')->default('active');
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('booking_code')->nullable();
            $table->timestamps();
        });
    }

    $env = createAvailabilityTestEnvironment(1);
    $service = app(OrderChecklistService::class);

    $bookingCode = 'MC-20261201-PARENT-01';

    $parentBooking = Booking::create([
        'user_id' => $env['customer']->id_akun,
        'tenant_id' => $env['tenant']->id_tenant,
        'product_name' => $env['produk']->nama_produk,
        'booking_code' => $bookingCode,
        'status' => 'active',
        'total_amount' => 500000,
    ]);

    $detailBooking = DetailPemesananTenant::create([
        'sub_order_eksternal' => $bookingCode,
        'id_tenant' => $env['tenant']->id_tenant,
        'id_produk' => $env['produk']->id_produk,
        'id_ktp' => $env['ktp']->id_ktp,
        'url_foto_ktp' => $env['ktp']->url_foto_ktp,
        'waktu_ambil_booking' => Carbon::now(),
        'waktu_kembali_booking' => Carbon::now()->addDay(),
        'durasi_sewa_hari' => 1,
        'harga_sewa_booking' => 500000,
        'total_harga' => 500000,
        'status_harga' => 'Lunas',
        'is_payment_verified' => true,
        'status_sewa' => 'sedang disewa',
    ]);

    $service->confirmReturn($env['mitra'], $detailBooking->id_pemesanan, [
        'kondisi_fisik_akhir_ok' => true,
        'kondisi_kerusakan' => 'baik',
    ]);

    $parentBooking->refresh();
    expect($parentBooking->status)->toBe('selesai');
});

test('expired pending payment soft-hold (> 15 minutes) does not block unit availability', function () {
    $env = createAvailabilityTestEnvironment(1);
    $produk = $env['produk'];

    // Booking created 20 minutes ago and still pending payment
    DetailPemesananTenant::create([
        'sub_order_eksternal' => 'MC-EXPIRED-HOLD',
        'id_tenant' => $env['tenant']->id_tenant,
        'id_produk' => $produk->id_produk,
        'id_ktp' => $env['ktp']->id_ktp,
        'url_foto_ktp' => $env['ktp']->url_foto_ktp,
        'waktu_ambil_booking' => Carbon::now(),
        'waktu_kembali_booking' => Carbon::now()->addDay(),
        'durasi_sewa_hari' => 1,
        'harga_sewa_booking' => 500000,
        'total_harga' => 500000,
        'status_harga' => 'Menunggu Pembayaran',
        'status_sewa' => 'Menunggu Pembayaran',
        'created_at' => Carbon::now()->subMinutes(20),
    ]);

    // Should NOT block unit because it's past the 15-minute soft-hold window
    expect($produk->isAvailable())->toBeTrue()
        ->and($produk->getAvailableStock())->toBe(1);
});
