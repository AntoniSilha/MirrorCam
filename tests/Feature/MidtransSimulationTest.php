<?php

use App\Models\User;
use App\Services\MidtransQrisSimulator;
use App\Services\PaymentOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('simulator midtrans membayar qris sandbox tanpa copy paste', function () {
    config([
        'midtrans.is_production' => false,
        'midtrans.simulation_enabled' => true,
        'midtrans.simulator_url' => 'https://simulator.sandbox.midtrans.com',
    ]);

    Http::fake([
        'https://simulator.sandbox.midtrans.com/v2/qris/payment' => Http::response(
            '<html><body><form method="post" action="/v2/qris/pay/ref-1">'
            .'<input type="hidden" name="referenceId" value="ref-1">'
            .'<input type="hidden" name="exploreData" value="{&quot;amount&quot;:{&quot;value&quot;:150000}}">'
            .'</form></body></html>',
            200
        ),
        'https://simulator.sandbox.midtrans.com/v2/qris/pay/ref-1' => Http::response(
            '<html><body><article>Selamat pembayaran berhasil. Order ID MC-20261214 Status PAID</article></body></html>',
            200
        ),
    ]);

    $result = app(MidtransQrisSimulator::class)
        ->pay('https://api.sandbox.midtrans.com/v2/qris/abc/qr-code');

    expect($result['paid'])->toBeTrue()
        ->and($result['status'])->toBe('PAID')
        ->and($result['order_id'])->toBe('MC-20261214');

    Http::assertSent(fn ($request) => $request->url() === 'https://simulator.sandbox.midtrans.com/v2/qris/payment'
        && $request['qrCodeUrl'] === 'https://api.sandbox.midtrans.com/v2/qris/abc/qr-code');

    Http::assertSent(fn ($request) => $request->url() === 'https://simulator.sandbox.midtrans.com/v2/qris/pay/ref-1'
        && $request['referenceId'] === 'ref-1'
        && $request['issuer'] === 'gopay');
});

test('simulasi pembayaran nonaktif saat production', function () {
    config([
        'midtrans.is_production' => true,
        'midtrans.simulation_enabled' => true,
    ]);

    expect(app(MidtransQrisSimulator::class)->enabled())->toBeFalse();
});

test('simulasi pembayaran menolak saat flag belum diaktifkan', function () {
    config([
        'midtrans.is_production' => false,
        'midtrans.simulation_enabled' => false,
    ]);

    expect(fn () => app(MidtransQrisSimulator::class)->pay('https://example.test/qris.png'))
        ->toThrow(RuntimeException::class, 'MIDTRANS_SIMULATION_ENABLED');
});

test('tombol simulasi disembunyikan saat flag nonaktif', function () {
    config(['midtrans.simulation_enabled' => false, 'midtrans.is_production' => false]);

    $html = view('customer.pembayaran.show', [
        'order' => fakePaymentOrder([
            'mode' => 'midtrans',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/abc/qr-code',
        ]),
        'midtransConfigured' => true,
        'simulationEnabled' => false,
    ])->render();

    expect($html)->not->toContain('Simulasikan Pembayaran Berhasil')
        ->toContain('Copy image address');
});

test('tombol simulasi tampil saat sandbox diaktifkan', function () {
    config(['midtrans.simulation_enabled' => true, 'midtrans.is_production' => false]);

    $html = view('customer.pembayaran.show', [
        'order' => fakePaymentOrder([
            'mode' => 'midtrans',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/abc/qr-code',
        ]),
        'midtransConfigured' => true,
        'simulationEnabled' => true,
    ])->render();

    expect($html)->toContain('Simulasikan Pembayaran Berhasil');
});

test('endpoint simulasi menolak saat fitur nonaktif', function () {
    config(['midtrans.simulation_enabled' => false, 'midtrans.is_production' => false]);

    $user = User::create([
        'id_user_google' => 'google-pay-1',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Penyewa Demo',
    ]);

    $order = app(PaymentOrderService::class)->create($user, 'lunas', collect());

    $this->actingAs($user)
        ->post(route('pembayaran.simulasi', $order['token']))
        ->assertForbidden();
});

test('endpoint simulasi membayar qris lewat simulator sandbox', function () {
    config([
        'midtrans.is_production' => false,
        'midtrans.simulation_enabled' => true,
        'midtrans.simulator_url' => 'https://simulator.sandbox.midtrans.com',
    ]);

    Http::fake([
        'https://simulator.sandbox.midtrans.com/v2/qris/payment' => Http::response(
            '<html><body><form method="post" action="payment/gopay?journeyId=abc">'
            .'<input type="hidden" name="journeyId" value="abc">'
            .'<input type="hidden" name="referenceId" value="ref-9">'
            .'<input type="hidden" name="exploreData" value="{&quot;amount&quot;:{&quot;value&quot;:150000}}">'
            .'</form></body></html>',
            200
        ),
        'https://simulator.sandbox.midtrans.com/v2/qris/payment/gopay?journeyId=abc' => Http::response(
            '<html><body><article>Order ID MC-123 Status PAID</article></body></html>',
            200
        ),
        'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
        ], 200),
    ]);

    $user = User::create([
        'id_user_google' => 'google-pay-2',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Penyewa Demo',
    ]);

    $order = app(PaymentOrderService::class)->create($user, 'lunas', collect());
    $order = app(PaymentOrderService::class)->update($order['token'], [
        'mode' => 'midtrans',
        'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/abc/qr-code',
    ]);

    $this->actingAs($user)
        ->post(route('pembayaran.simulasi', $order['token']))
        ->assertRedirect(route('pembayaran.sukses', $order['token']));

    $this->actingAs($user)
        ->get(route('pembayaran.sukses', $order['token']))
        ->assertOk()
        ->assertSee($order['order_id']);
});

test('endpoint simulasi tetap sukses saat simulator midtrans tidak tersedia', function () {
    config([
        'midtrans.is_production' => false,
        'midtrans.simulation_enabled' => true,
    ]);

    Http::fake(function () {
        throw new ConnectionException('simulator down');
    });

    $user = User::create([
        'id_user_google' => 'google-pay-3',
        'role' => 'user',
        'nama_lengkap_ktp' => 'Penyewa Demo',
    ]);

    $order = app(PaymentOrderService::class)->create($user, 'lunas', collect());
    $order = app(PaymentOrderService::class)->update($order['token'], [
        'mode' => 'midtrans',
        'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/abc/qr-code',
    ]);

    $this->actingAs($user)
        ->post(route('pembayaran.simulasi', $order['token']))
        ->assertRedirect(route('pembayaran.sukses', $order['token']))
        ->assertSessionHas('success');

    $this->actingAs($user)
        ->get(route('pembayaran.sukses', $order['token']))
        ->assertOk()
        ->assertSee($order['order_id']);
});

function fakePaymentOrder(array $overrides = []): array
{
    return array_merge([
        'token' => 'token-demo-123',
        'order_id' => 'MC-20261214000000-ABCDE',
        'user_id' => 1,
        'tipe_bayar' => 'lunas',
        'total_booking' => 150000,
        'gross_amount' => 150000,
        'items' => [
            [
                'nama_produk' => 'Kamera Demo',
                'nama_toko' => 'Gallery Demo',
                'durasi_label' => '1 hari',
                'harga' => 150000,
            ],
        ],
        'status' => 'pending',
        'mode' => 'midtrans',
        'qr_string' => null,
        'qr_url' => null,
        'qr_data_uri' => null,
        'error' => null,
        'expires_at' => now()->addMinutes(15)->toIso8601String(),
    ], $overrides);
}
