<?php

namespace App\Services;

use App\Models\Withdrawal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class IrisPayoutService
{
    public const BANK_CODE_MAP = [
        'BCA' => 'bca',
        'BRI' => 'bri',
        'BNI' => 'bni',
        'MANDIRI' => 'mandiri',
        'BSI' => 'bsm',
        'BTN' => 'btn',
        'CIMB' => 'cimb',
        'PERMATA' => 'permata',
        'DANA' => 'dana',
        'OVO' => 'ovo',
        'GOPAY' => 'gopay',
        'SHOPEEPAY' => 'shopeepay',
    ];

    public function hasLiveKeys(): bool
    {
        return trim((string) config('grozi.midtrans.iris_creator_key', '')) !== '';
    }

    public function normalizeBankCode(string $bankName): string
    {
        $upper = strtoupper(trim($bankName));
        foreach (self::BANK_CODE_MAP as $label => $code) {
            if ($upper === $label || str_contains($upper, $label)) {
                return $code;
            }
        }
        return Str::slug($bankName, '_');
    }

    /**
     * Validasi nama pemilik rekening via Midtrans Iris Sandbox API
     * (jika MIDTRANS_IRIS_CREATOR_KEY belum diisi, mengembalikan status simulasi validasi).
     */
    public function validateBankAccount(string $bankName, string $accountNumber, string $fallbackHolder = ''): array
    {
        $bankCode = $this->normalizeBankCode($bankName);
        $cleanNumber = preg_replace('/[^0-9]/', '', $accountNumber);

        if ($this->hasLiveKeys()) {
            $creatorKey = (string) config('grozi.midtrans.iris_creator_key');
            $baseUrl = rtrim((string) config('grozi.midtrans.iris_base_url'), '/');

            try {
                $response = Http::withBasicAuth($creatorKey, '')
                    ->acceptJson()
                    ->timeout(20)
                    ->get("{$baseUrl}/account_validation", [
                        'bank' => $bankCode,
                        'account' => $cleanNumber,
                    ]);

                $json = $response->json() ?? [];
                if ($response->successful() && ! empty($json['account_name'])) {
                    return [
                        'valid' => true,
                        'mode' => 'iris_sandbox',
                        'bank_code' => $bankCode,
                        'account_no' => $json['account_no'] ?? $cleanNumber,
                        'account_name' => $json['account_name'],
                        'message' => 'Rekening berhasil divalidasi langsung lewat Midtrans Iris Sandbox.',
                        'raw' => $json,
                    ];
                }

                return [
                    'valid' => false,
                    'mode' => 'iris_sandbox',
                    'bank_code' => $bankCode,
                    'account_no' => $cleanNumber,
                    'account_name' => null,
                    'message' => $json['error_message'] ?? 'Validasi rekening gagal di Midtrans Iris Sandbox.',
                    'raw' => $json,
                ];
            } catch (\Throwable $e) {
                return [
                    'valid' => false,
                    'mode' => 'iris_sandbox',
                    'bank_code' => $bankCode,
                    'account_no' => $cleanNumber,
                    'account_name' => null,
                    'message' => 'Koneksi ke Midtrans Iris gagal: ' . $e->getMessage(),
                ];
            }
        }

        // Mode Gateway Simulator (ketika Iris Creator Key belum diisi)
        $isValidLength = strlen($cleanNumber) >= 8;
        return [
            'valid' => $isValidLength,
            'mode' => 'payout_simulator',
            'bank_code' => $bankCode,
            'account_no' => $cleanNumber,
            'account_name' => $isValidLength ? ($fallbackHolder !== '' ? strtoupper($fallbackHolder) : 'PEMILIK REKENING TERVERIFIKASI') : null,
            'message' => $isValidLength
                ? 'Validasi format rekening OK (mode Gateway Simulator — isi MIDTRANS_IRIS_CREATOR_KEY di .env untuk validasi bank Iris asli).'
                : 'Nomor rekening minimal 8 digit.',
        ];
    }

    /**
     * Buat transaksi disbursement via Midtrans Iris Sandbox API
     * atau siapkan halaman Payout Gateway Simulator (/payout-simulator/{code}).
     */
    public function createPayout(Withdrawal $withdrawal): Withdrawal
    {
        $bankCode = $this->normalizeBankCode($withdrawal->bank_name);
        $cleanNumber = preg_replace('/[^0-9]/', '', $withdrawal->account_number);
        $email = $withdrawal->user?->email ?? $withdrawal->store?->owner?->email ?? 'seller@grozi.app';

        if ($this->hasLiveKeys()) {
            $creatorKey = (string) config('grozi.midtrans.iris_creator_key');
            $approverKey = (string) config('grozi.midtrans.iris_approver_key', '');
            $baseUrl = rtrim((string) config('grozi.midtrans.iris_base_url'), '/');

            try {
                $payload = [
                    'payouts' => [
                        [
                            'beneficiary_name' => $withdrawal->account_holder,
                            'beneficiary_account' => $cleanNumber,
                            'beneficiary_bank' => $bankCode,
                            'beneficiary_email' => $email,
                            'amount' => (string) number_format($withdrawal->amount, 2, '.', ''),
                            'notes' => 'Grozi ' . $withdrawal->withdrawal_code,
                        ],
                    ],
                ];

                $response = Http::withBasicAuth($creatorKey, '')
                    ->acceptJson()
                    ->timeout(25)
                    ->post("{$baseUrl}/payouts", $payload);

                $json = $response->json() ?? ['body' => $response->body()];
                $created = $json['payouts'][0] ?? null;

                if ($response->successful() && $created && ! empty($created['reference_no'])) {
                    $refNo = (string) $created['reference_no'];
                    $irisStatus = (string) ($created['status'] ?? 'queued');

                    // Auto-approve jika approver key tersedia
                    if ($approverKey !== '') {
                        try {
                            $approveRes = Http::withBasicAuth($approverKey, '')
                                ->acceptJson()
                                ->timeout(20)
                                ->post("{$baseUrl}/payouts/approve", [
                                    'reference_nos' => [$refNo],
                                ]);
                            if ($approveRes->successful()) {
                                $irisStatus = 'processed';
                                $json['approve_response'] = $approveRes->json();
                            }
                        } catch (\Throwable $e) {
                            $json['approve_error'] = $e->getMessage();
                        }
                    }

                    $withdrawal->update([
                        'gateway' => 'iris_sandbox',
                        'gateway_reference' => $refNo,
                        'transfer_reference' => $refNo,
                        'gateway_url' => url('/payout-simulator/' . urlencode($withdrawal->withdrawal_code)),
                        'gateway_status' => $irisStatus,
                        'gateway_response' => $json,
                        'status' => $irisStatus === 'completed' ? 'paid' : 'approved',
                        'processed_at' => $irisStatus === 'completed' ? now() : null,
                    ]);

                    return $withdrawal->fresh();
                }

                // Simpan error nyata dari Iris API agar tidak menipu user
                $withdrawal->update([
                    'gateway' => 'iris_sandbox',
                    'gateway_url' => url('/payout-simulator/' . urlencode($withdrawal->withdrawal_code)),
                    'gateway_status' => 'failed_create',
                    'gateway_response' => $json,
                ]);

                return $withdrawal->fresh();
            } catch (\Throwable $e) {
                $withdrawal->update([
                    'gateway' => 'iris_sandbox',
                    'gateway_url' => url('/payout-simulator/' . urlencode($withdrawal->withdrawal_code)),
                    'gateway_status' => 'error',
                    'gateway_response' => ['error' => $e->getMessage()],
                ]);
                return $withdrawal->fresh();
            }
        }

        // Mode Gateway Simulator (ketika Iris API Key belum diisi)
        $ref = 'IRIS-SIM-' . strtoupper(Str::random(10));
        $withdrawal->update([
            'gateway' => 'payout_simulator',
            'gateway_reference' => $ref,
            'gateway_url' => url('/payout-simulator/' . urlencode($withdrawal->withdrawal_code)),
            'gateway_status' => 'queued',
            'gateway_response' => [
                'mode' => 'payout_simulator',
                'note' => 'Isi MIDTRANS_IRIS_CREATOR_KEY & MIDTRANS_IRIS_APPROVER_KEY di .env untuk transfer otomatis langsung lewat Midtrans Iris Sandbox API.',
            ],
        ]);

        return $withdrawal->fresh();
    }

    public function syncStatus(Withdrawal $withdrawal): Withdrawal
    {
        if ($withdrawal->gateway !== 'iris_sandbox' || ! $this->hasLiveKeys() || ! $withdrawal->gateway_reference) {
            return $withdrawal;
        }

        $creatorKey = (string) config('grozi.midtrans.iris_creator_key');
        $baseUrl = rtrim((string) config('grozi.midtrans.iris_base_url'), '/');

        try {
            $res = Http::withBasicAuth($creatorKey, '')
                ->acceptJson()
                ->timeout(20)
                ->get("{$baseUrl}/payouts/" . urlencode($withdrawal->gateway_reference));

            if ($res->successful()) {
                $json = $res->json() ?? [];
                $irisStatus = strtolower((string) ($json['status'] ?? $withdrawal->gateway_status));
                $mappedStatus = match ($irisStatus) {
                    'completed' => 'paid',
                    'failed', 'rejected' => 'rejected',
                    'processed', 'approved' => 'approved',
                    default => 'pending',
                };

                $withdrawal->update([
                    'gateway_status' => $irisStatus,
                    'gateway_response' => $json,
                    'status' => $mappedStatus,
                    'transfer_reference' => $withdrawal->gateway_reference,
                    'processed_at' => in_array($mappedStatus, ['paid', 'rejected'], true) ? now() : $withdrawal->processed_at,
                ]);
            }
        } catch (\Throwable) {
            // Keep existing status if transient timeout
        }

        return $withdrawal->fresh();
    }
}
