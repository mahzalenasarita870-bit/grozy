<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransService
{
    public function createSnapTransaction(Order $order): Payment
    {
        $gatewayOrderId = $order->order_code . '-' . strtoupper(Str::random(4));
        $serverKey = (string) config('grozi.midtrans.server_key', '');
        $snapUrl = (string) config('grozi.midtrans.snap_url');

        $payload = [
            'transaction_details' => [
                'order_id' => $gatewayOrderId,
                'gross_amount' => (int) $order->total_price,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'email' => $order->customer_email ?: 'pelanggan@grozi.app',
                'phone' => $order->customer_phone ?: '081234567890',
                'shipping_address' => [
                    'first_name' => $order->customer_name,
                    'phone' => $order->customer_phone ?: '081234567890',
                    'address' => mb_substr($order->shipping_address, 0, 200),
                ],
            ],
            'item_details' => $order->items->map(fn ($item) => [
                'id' => (string) ($item->product_id ?? $item->id),
                'price' => (int) $item->unit_price,
                'quantity' => (int) $item->qty,
                'name' => mb_substr($item->product_name, 0, 50),
            ])->push([
                'id' => 'ONGKIR',
                'price' => (int) $order->shipping_cost,
                'quantity' => 1,
                'name' => 'Ongkir ' . strtoupper($order->courier_code) . ' ' . $order->courier_service,
            ])->values()->all(),
            'callbacks' => [
                'finish' => url('/payment-finish?order_code=' . urlencode($order->order_code)),
                'unfinish' => url('/payment-finish?order_code=' . urlencode($order->order_code) . '&status=pending'),
                'error' => url('/payment-finish?order_code=' . urlencode($order->order_code) . '&status=error'),
            ],
        ];

        $snapToken = null;
        $redirectUrl = null;
        $rawResponse = [];
        $mode = 'sandbox_simulator';

        if ($serverKey !== '') {
            try {
                $response = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->timeout(15)
                    ->post($snapUrl, $payload);

                $rawResponse = $response->json() ?? ['body' => $response->body()];
                if ($response->successful()) {
                    $snapToken = $response->json('token');
                    $redirectUrl = $response->json('redirect_url');
                    $mode = config('grozi.midtrans.is_production') ? 'production' : 'sandbox';
                } else {
                    \Illuminate\Support\Facades\Log::warning('Midtrans Snap API gagal', [
                        'order_code' => $order->order_code,
                        'status' => $response->status(),
                        'response' => $rawResponse,
                    ]);
                }
            } catch (\Throwable $e) {
                $rawResponse = ['error' => $e->getMessage()];
                \Illuminate\Support\Facades\Log::warning('Midtrans Snap API exception', [
                    'order_code' => $order->order_code,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! $snapToken) {
            $snapToken = 'SANDBOX-' . Str::random(24);
            $redirectUrl = url('/payment-simulator/' . urlencode($gatewayOrderId));
            $rawResponse = array_merge($rawResponse, [
                'mode' => $mode,
                'note' => 'MIDTRANS_SERVER_KEY belum diisi di .env, menggunakan simulator pembayaran lokal otomatis untuk demo/testing.',
            ]);
        }

        return Payment::create([
            'order_id' => $order->id,
            'gateway' => 'midtrans',
            'gateway_order_id' => $gatewayOrderId,
            'gross_amount' => (int) $order->total_price,
            'snap_token' => $snapToken,
            'redirect_url' => $redirectUrl,
            'transaction_status' => 'pending',
            'raw_response' => $rawResponse,
        ]);
    }

    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('grozi.midtrans.server_key', '');
        if ($serverKey === '') {
            return true;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        return hash_equals($expected, $signatureKey);
    }

    public function fetchTransactionStatus(string $gatewayOrderId): ?array
    {
        $serverKey = (string) config('grozi.midtrans.server_key', '');
        if ($serverKey === '') {
            return null;
        }

        $baseUrl = config('grozi.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(20)
                ->get("{$baseUrl}/" . urlencode($gatewayOrderId) . '/status');

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public function mapPaymentStatus(string $transactionStatus): string
    {
        return match (strtolower($transactionStatus)) {
            'capture', 'settlement', 'paid' => 'paid',
            'expire', 'expired' => 'expired',
            'deny', 'cancel', 'failure', 'failed' => 'failed',
            'refund', 'partial_refund' => 'refunded',
            default => 'pending',
        };
    }
}
