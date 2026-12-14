<?php

namespace App\Services;

use DOMDocument;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Menjalankan pembayaran QRIS sandbox lewat simulator web Midtrans secara
 * otomatis, tanpa perlu menyalin URL gambar QR ke simulator secara manual.
 *
 * Simulator Midtrans bekerja dengan dua form POST tanpa autentikasi:
 * 1. POST /v2/qris/payment  (qrCodeUrl)
 * 2. POST ke action form hasil langkah 1 (referenceId, exploreData, issuer)
 */
class MidtransQrisSimulator
{
    public function enabled(): bool
    {
        return (bool) config('midtrans.simulation_enabled')
            && ! (bool) config('midtrans.is_production');
    }

    /**
     * @return array{paid: bool, order_id: ?string, status: ?string, message: string}
     */
    public function pay(string $qrUrl, ?string $issuer = null): array
    {
        $this->assertEnabled();

        $base = rtrim((string) config('midtrans.simulator_url', 'https://simulator.sandbox.midtrans.com'), '/');
        $scanUrl = $base.'/v2/qris/payment';

        $scan = Http::asForm()
            ->accept('text/html')
            ->timeout(30)
            ->post($scanUrl, ['qrCodeUrl' => $qrUrl]);

        if ($scan->failed()) {
            throw new RuntimeException('Simulator Midtrans menolak permintaan QR (HTTP '.$scan->status().').');
        }

        [$action, $fields] = $this->parsePayForm($scan->body());

        if ($action === null || $fields === []) {
            throw new RuntimeException('Form pembayaran simulator tidak ditemukan. QRIS mungkin sudah kedaluwarsa.');
        }

        $payUrl = $this->resolveUrl($scanUrl, $action);

        $payload = array_merge($fields, [
            'issuer' => $issuer ?: (string) config('midtrans.qris_acquirer', 'gopay'),
        ]);

        $result = Http::asForm()
            ->accept('text/html')
            ->timeout(30)
            ->post($payUrl, $payload);

        if ($result->failed()) {
            throw new RuntimeException('Simulator Midtrans gagal memproses pembayaran (HTTP '.$result->status().').');
        }

        $text = $this->plainText($result->body());

        if (! preg_match('/Order ID\s+(\S+)\s+Status\s+(\S+)/i', $text, $matches)) {
            return [
                'paid' => false,
                'order_id' => null,
                'status' => null,
                'message' => $text !== '' ? $text : 'Simulator tidak mengembalikan status pembayaran.',
            ];
        }

        $status = strtoupper($matches[2]);

        return [
            'paid' => $status === 'PAID',
            'order_id' => $matches[1],
            'status' => $status,
            'message' => $status === 'PAID'
                ? 'Pembayaran sandbox berhasil.'
                : 'Status pembayaran sandbox: '.$status.'.',
        ];
    }

    /**
     * @return array{0: ?string, 1: array<string, string>}
     */
    private function parsePayForm(string $html): array
    {
        if (trim($html) === '') {
            return [null, []];
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $form = $document->getElementsByTagName('form')->item(0);

        if (! $form) {
            return [null, []];
        }

        $fields = [];

        foreach ($form->getElementsByTagName('input') as $input) {
            $name = $input->getAttribute('name');

            if ($name !== '' && strtolower($input->getAttribute('type')) === 'hidden') {
                $fields[$name] = $input->getAttribute('value');
            }
        }

        if (! isset($fields['referenceId'])) {
            return [null, []];
        }

        return [$form->getAttribute('action'), $fields];
    }

    private function resolveUrl(string $base, string $action): string
    {
        $action = html_entity_decode(trim($action));

        if ($action === '') {
            return $base;
        }

        return (string) UriResolver::resolve(new Uri($base), new Uri($action));
    }

    private function plainText(string $html): string
    {
        $text = (string) preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', $html);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function assertEnabled(): void
    {
        if ((bool) config('midtrans.is_production')) {
            throw new RuntimeException('Simulasi pembayaran hanya tersedia di sandbox Midtrans.');
        }

        if (! (bool) config('midtrans.simulation_enabled')) {
            throw new RuntimeException('Simulasi pembayaran belum diaktifkan (MIDTRANS_SIMULATION_ENABLED).');
        }
    }
}
