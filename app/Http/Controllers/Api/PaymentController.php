<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\FcmService;
use App\Services\FirestoreSyncService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected MidtransService $midtrans,
        protected FcmService $fcm,
        protected FirestoreSyncService $firestoreSync
    ) {
    }

    public function createSnap(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::with(['items', 'store.owner', 'payment'])->findOrFail($data['order_id']);

        // Pakai ulang Snap URL yang sudah ada bila masih pending & valid (menghindari duplikat order_id gateway)
        $existingPayment = $order->payment;
        if (
            $existingPayment &&
            ! empty($existingPayment->redirect_url) &&
            ! empty($existingPayment->snap_token) &&
            in_array(strtolower((string) $existingPayment->transaction_status), ['pending', ''], true)
        ) {
            $payment = $existingPayment;
        } else {
            $payment = $this->midtrans->createSnapTransaction($order);
        }

        return response()->json([
            'success' => true,
            'message' => 'Token pembayaran Midtrans Snap berhasil dibuat.',
            'data' => [
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'gateway_order_id' => $payment->gateway_order_id,
                'snap_token' => $payment->snap_token,
                'redirect_url' => $payment->redirect_url,
                'gross_amount' => $payment->gross_amount,
                'client_key' => config('grozi.midtrans.client_key'),
                'is_production' => (bool) config('grozi.midtrans.is_production'),
            ],
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (! $this->midtrans->verifySignature($payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Midtrans signature key.',
            ], 403);
        }

        $gatewayOrderId = (string) ($payload['order_id'] ?? '');
        $txStatus = (string) ($payload['transaction_status'] ?? 'pending');
        $paymentStatus = $this->midtrans->mapPaymentStatus($txStatus);

        $payment = Payment::where('gateway_order_id', $gatewayOrderId)->first();
        if (! $payment) {
            return response()->json([
                'success' => true,
                'message' => 'Webhook diterima (demo order_id tidak ditemukan di database).',
                'mapped_status' => $paymentStatus,
            ]);
        }

        $payment->update([
            'transaction_id' => $payload['transaction_id'] ?? $payment->transaction_id,
            'payment_type' => $payload['payment_type'] ?? $payment->payment_type,
            'transaction_status' => $txStatus,
            'raw_response' => $payload,
            'paid_at' => $paymentStatus === 'paid' ? now() : $payment->paid_at,
        ]);

        $order = $payment->order;
        if ($order) {
            $order->update([
                'payment_status' => $paymentStatus,
                'payment_method' => 'Midtrans (' . strtoupper((string) ($payload['payment_type'] ?? 'SNAP')) . ')',
                'status' => $paymentStatus === 'paid' && $order->status === 'Menunggu Konfirmasi'
                    ? 'Diproses'
                    : $order->status,
            ]);

            try {
                $this->firestoreSync->syncOrderToFirestore($order->fresh(['items', 'store', 'user']));
            } catch (\Throwable) {}

            if ($paymentStatus === 'paid') {
                $customer = $order->user ?? ($order->customer_email ? \App\Models\User::where('email', $order->customer_email)->first() : null);
                $this->fcm->sendToUser(
                    $customer,
                    "Pembayaran Diterima #{$order->order_code}",
                    'Terima kasih! Pembayaran Anda telah terverifikasi otomatis dan pesanan sedang diproses.',
                    'payment',
                    ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
                    'customer'
                );
                $seller = $order->store?->owner ?? \App\Models\User::where('role', 'seller')->first();
                $this->fcm->sendToUser(
                    $seller,
                    "Pesanan Dibayar #{$order->order_code}",
                    "Pembayaran dari {$order->customer_name} sudah lunas (Rp " . number_format($order->total_price, 0, ',', '.') . '). Segera proses pesanan!',
                    'payment',
                    ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
                    'seller'
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook pembayaran berhasil diproses.',
            'payment_status' => $paymentStatus,
        ]);
    }

    public function status(Order $order): JsonResponse
    {
        $payment = $order->payment;

        // Jika belum paid & memakai Midtrans server key nyata, cek status langsung ke Midtrans Sandbox API
        if ($payment && $order->payment_status !== 'paid') {
            $remote = $this->midtrans->fetchTransactionStatus($payment->gateway_order_id);
            if ($remote && isset($remote['transaction_status'])) {
                $mapped = $this->midtrans->mapPaymentStatus((string) $remote['transaction_status']);
                $payment->update([
                    'transaction_id' => $remote['transaction_id'] ?? $payment->transaction_id,
                    'payment_type' => $remote['payment_type'] ?? $payment->payment_type,
                    'transaction_status' => (string) $remote['transaction_status'],
                    'raw_response' => $remote,
                    'paid_at' => $mapped === 'paid' ? now() : $payment->paid_at,
                ]);
                if ($mapped !== $order->payment_status) {
                    $order->update([
                        'payment_status' => $mapped,
                        'status' => $mapped === 'paid' ? 'Diproses' : $order->status,
                    ]);
                    try {
                        $this->firestoreSync->syncOrderToFirestore($order->fresh(['items', 'store', 'user']));
                    } catch (\Throwable) {}
                    if ($mapped === 'paid') {
                        $customer = $order->user ?? ($order->customer_email ? \App\Models\User::where('email', $order->customer_email)->first() : null);
                        $this->fcm->sendToUser(
                            $customer,
                            "Pembayaran Diterima #{$order->order_code}",
                            'Pembayaran Anda terverifikasi LUNAS dan pesanan sedang diproses penjual!',
                            'payment',
                            ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
                            'customer'
                        );
                        $seller = $order->store?->owner ?? \App\Models\User::where('role', 'seller')->first();
                        $this->fcm->sendToUser(
                            $seller,
                            "Pesanan Dibayar #{$order->order_code}",
                            "Pembayaran dari {$order->customer_name} sudah lunas. Silakan siapkan pesanan.",
                            'payment',
                            ['order_id' => (string) $order->id, 'order_code' => $order->order_code],
                            'seller'
                        );
                    }
                }
            }
        }

        $order->refresh();

        return response()->json([
            'success' => true,
            'data' => [
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'payment_status' => $order->payment_status,
                'order_status' => $order->status,
                'payment' => $order->payment,
            ],
        ]);
    }
}
