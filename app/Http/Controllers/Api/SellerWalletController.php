<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\FcmService;
use App\Services\FirestoreSyncService;
use App\Services\IrisPayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SellerWalletController extends Controller
{
    public function __construct(
        protected FcmService $fcm,
        protected IrisPayoutService $iris,
        protected FirestoreSyncService $firestoreSync
    ) {
    }

    protected function resolveStore(Request $request): ?Store
    {
        $user = $request->user('sanctum');

        if ($request->filled('store_id')) {
            $store = Store::find($request->integer('store_id'));
            if ($store && ($user?->role === 'seller' && $store->owner_id && $store->owner_id !== $user->id)) {
                return null;
            }
            return $store;
        }

        if ($user && $user->role === 'seller') {
            $owned = Store::where('owner_id', $user->id)->first();
            if ($owned) {
                return $owned;
            }
        }

        if ($request->filled('store_name')) {
            $name = trim((string) $request->input('store_name'));
            return Store::where('name', 'like', "%{$name}%")->first();
        }

        return null;
    }

    public function wallet(Request $request): JsonResponse
    {
        $store = $this->resolveStore($request);
        if (! $store) {
            return response()->json([
                'success' => false,
                'message' => 'Toko tidak ditemukan atau Anda tidak memiliki akses ke toko ini.',
            ], 404);
        }

        $wallet = $store->walletSummary();
        $withdrawals = $store->withdrawals()
            ->latest()
            ->get()
            ->map(fn (Withdrawal $wd) => [
                'id' => $wd->id,
                'withdrawal_code' => $wd->withdrawal_code,
                'amount' => $wd->amount,
                'bank_name' => $wd->bank_name,
                'account_number' => $wd->account_number,
                'account_holder' => $wd->account_holder,
                'status' => $wd->status,
                'status_label' => $wd->status_label,
                'gateway' => $wd->gateway,
                'gateway_reference' => $wd->gateway_reference,
                'gateway_url' => $wd->gateway_url ?: url('/payout-simulator/' . urlencode($wd->withdrawal_code)),
                'gateway_status' => $wd->gateway_status,
                'seller_note' => $wd->seller_note,
                'admin_note' => $wd->admin_note,
                'transfer_reference' => $wd->transfer_reference,
                'created_at' => $wd->created_at?->toIso8601String(),
                'processed_at' => $wd->processed_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'store' => [
                    'id' => $store->id,
                    'name' => $store->name,
                    'slug' => $store->slug,
                    'bank_name' => $store->bank_name,
                    'bank_account_number' => $store->bank_account_number,
                    'bank_account_holder' => $store->bank_account_holder,
                ],
                'wallet' => $wallet,
                'withdrawals' => $withdrawals,
                'is_live_iris' => $this->iris->hasLiveKeys(),
            ],
        ]);
    }

    public function validateBank(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:60',
            'account_number' => 'required|string|max:60',
            'account_holder' => 'nullable|string|max:120',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->iris->validateBankAccount(
                $data['bank_name'],
                $data['account_number'],
                (string) ($data['account_holder'] ?? '')
            ),
        ]);
    }

    public function payoutStatus(string $withdrawalCode): JsonResponse
    {
        $wd = Withdrawal::with('store')->where('withdrawal_code', $withdrawalCode)->first();
        if (! $wd) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi penarikan tidak ditemukan.',
            ], 404);
        }

        if ($this->iris->hasLiveKeys() && $wd->gateway === 'iris_sandbox') {
            $wd = $this->iris->syncStatus($wd);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'withdrawal_code' => $wd->withdrawal_code,
                'status' => $wd->status,
                'status_label' => $wd->status_label,
                'gateway' => $wd->gateway,
                'gateway_reference' => $wd->gateway_reference,
                'gateway_url' => $wd->gateway_url ?: url('/payout-simulator/' . urlencode($wd->withdrawal_code)),
                'gateway_status' => $wd->gateway_status,
                'transfer_reference' => $wd->transfer_reference,
                'amount' => $wd->amount,
                'wallet' => $wd->store?->walletSummary(),
            ],
        ]);
    }

    public function updateBankAccount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'store_id' => 'nullable|integer',
            'store_name' => 'nullable|string|max:150',
            'bank_name' => 'required|string|max:60',
            'bank_account_number' => 'required|string|max:60',
            'bank_account_holder' => 'required|string|max:120',
        ]);

        $store = $this->resolveStore($request);
        if (! $store) {
            return response()->json([
                'success' => false,
                'message' => 'Toko tidak ditemukan atau akses ditolak.',
            ], 404);
        }

        $store->update([
            'bank_name' => $data['bank_name'],
            'bank_account_number' => $data['bank_account_number'],
            'bank_account_holder' => $data['bank_account_holder'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rekening bank penjual berhasil disimpan ke database.',
            'data' => [
                'store_id' => $store->id,
                'bank_name' => $store->bank_name,
                'bank_account_number' => $store->bank_account_number,
                'bank_account_holder' => $store->bank_account_holder,
            ],
        ]);
    }

    public function requestWithdrawal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'store_id' => 'nullable|integer',
            'store_name' => 'nullable|string|max:150',
            'amount' => 'required|integer|min:10000',
            'bank_name' => 'nullable|string|max:60',
            'account_number' => 'nullable|string|max:60',
            'account_holder' => 'nullable|string|max:120',
            'seller_note' => 'nullable|string|max:255',
        ], [
            'amount.min' => 'Minimal penarikan adalah Rp 10.000.',
        ]);

        $store = $this->resolveStore($request);
        if (! $store) {
            return response()->json([
                'success' => false,
                'message' => 'Toko tidak ditemukan atau akses ditolak.',
            ], 404);
        }

        $bankName = trim((string) ($data['bank_name'] ?? $store->bank_name ?? ''));
        $accountNumber = trim((string) ($data['account_number'] ?? $store->bank_account_number ?? ''));
        $accountHolder = trim((string) ($data['account_holder'] ?? $store->bank_account_holder ?? ''));

        if ($bankName === '' || $accountNumber === '' || $accountHolder === '') {
            return response()->json([
                'success' => false,
                'message' => 'Lengkapi rekening tujuan terlebih dahulu.',
            ], 422);
        }

        try {
            $withdrawal = DB::transaction(function () use ($request, $store, $data, $bankName, $accountNumber, $accountHolder) {
                $lockedStore = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
                $wallet = $lockedStore->walletSummary();

                if ($data['amount'] > $wallet['available_balance']) {
                    throw new \RuntimeException(
                        'Saldo siap tarik tidak mencukupi. Tersedia: Rp ' . number_format($wallet['available_balance'], 0, ',', '.')
                    );
                }

                $lockedStore->update([
                    'bank_name' => $bankName,
                    'bank_account_number' => $accountNumber,
                    'bank_account_holder' => $accountHolder,
                ]);

                return Withdrawal::create([
                    'withdrawal_code' => 'WD-' . now()->format('md') . strtoupper(Str::random(4)),
                    'store_id' => $lockedStore->id,
                    'user_id' => $request->user('sanctum')?->id ?? $lockedStore->owner_id,
                    'amount' => (int) $data['amount'],
                    'bank_name' => $bankName,
                    'account_number' => $accountNumber,
                    'account_holder' => $accountHolder,
                    'status' => 'pending',
                    'seller_note' => $data['seller_note'] ?? null,
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $withdrawal = $this->iris->createPayout($withdrawal);

        try {
            $this->firestoreSync->syncWithdrawalToFirestore($withdrawal);
        } catch (\Throwable) {}

        foreach (User::where('role', 'admin')->get() as $admin) {
            $this->fcm->sendToUser(
                $admin,
                "Permintaan Tarik Dana #{$withdrawal->withdrawal_code}",
                "{$store->name} mengajukan penarikan Rp " . number_format($withdrawal->amount, 0, ',', '.') . " ke {$bankName} ({$accountNumber}).",
                'withdrawal',
                ['withdrawal_id' => (string) $withdrawal->id, 'store_id' => (string) $store->id],
                'admin'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan tarik dana berhasil dikirim dan menunggu konfirmasi serta transfer dari Admin.',
            'data' => [
                'withdrawal' => $withdrawal,
                'gateway_url' => null,
                'requires_admin_approval' => true,
                'is_live_iris' => $this->iris->hasLiveKeys(),
                'wallet' => $store->fresh()->walletSummary(),
            ],
        ], 201);
    }
}
