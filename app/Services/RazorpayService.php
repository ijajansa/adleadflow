<?php
namespace App\Services;

use App\Models\Business;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Razorpay checkout structure: order creation, checkout signature verify,
 * webhook signature verify, idempotent completion + GST invoice.
 * Without keys, payments run in honest test mode.
 */
class RazorpayService
{
    public function configured(): bool
    {
        return (bool) (config('adleadflow.razorpay.key') && config('adleadflow.razorpay.secret'));
    }

    public function createOrder(Payment $payment): array
    {
        if (!$this->configured()) {
            return ['mode' => 'test', 'order_id' => 'order_test_' . Str::lower(Str::random(12))];
        }
        $resp = Http::withBasicAuth(config('adleadflow.razorpay.key'), config('adleadflow.razorpay.secret'))
            ->timeout(20)->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round($payment->amount * 100),
                'currency' => 'INR',
                'receipt' => 'alf_pay_' . $payment->id,
                'notes' => ['business_id' => $payment->business_id, 'purpose' => $payment->purpose],
            ]);
        if (!$resp->successful()) {
            throw new \RuntimeException('Razorpay order nahi bana: ' . ($resp->json('error.description') ?? 'unknown error'));
        }
        return ['mode' => 'live', 'order_id' => $resp->json('id')];
    }

    public function verifyCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = config('adleadflow.razorpay.secret');
        if (!$secret) return false;
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $body, ?string $signature): bool
    {
        $secret = config('adleadflow.razorpay.webhook_secret');
        if (!$secret || !$signature) return false;
        return hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /**
     * Complete a payment exactly once (checkout verify OR webhook OR test).
     * Applies plan/wallet, issues GST invoice (18% inclusive breakup).
     */
    public function complete(Payment $payment, ?string $razorpayPaymentId = null): Payment
    {
        return DB::transaction(function () use ($payment, $razorpayPaymentId) {
            $payment = Payment::lockForUpdate()->find($payment->id);
            if ($payment->status === 'paid') return $payment;
            $business = Business::lockForUpdate()->find($payment->business_id);
            $amount = (float) $payment->amount;
            $gstRate = (float) config('adleadflow.gst_rate', 18);
            $taxable = round($amount * 100 / (100 + $gstRate), 2);
            $payment->update([
                'status' => 'paid',
                'razorpay_payment_id' => $razorpayPaymentId ?: $payment->razorpay_payment_id,
                'gateway_ref' => $payment->gateway_ref ?: ('pay_' . Str::lower(Str::random(14))),
                'taxable_amount' => $taxable,
                'gst_amount' => round($amount - $taxable, 2),
                'invoice_number' => $payment->invoice_number ?: 'ALF-' . now()->format('Y') . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
                'invoice_issued_at' => now(),
            ]);
            if ($payment->purpose === 'plan' && $payment->plan_slug) {
                $business->update(['plan_slug' => $payment->plan_slug, 'plan_expires_at' => now()->addMonth()]);
            }
            if ($payment->purpose === 'wallet') {
                $business->increment('wallet_balance', $amount);
                \App\Models\WalletTransaction::firstOrCreate(
                    ['reference' => 'recharge:' . $payment->id],
                    ['business_id' => $business->id, 'type' => 'credit', 'amount' => $amount,
                     'balance_after' => $business->fresh()->wallet_balance, 'reason' => 'Wallet recharge']
                );
                if ((float) $business->fresh()->wallet_balance >= (float) $business->low_balance_threshold) {
                    $business->update(['wallet_low_alerted_at' => null]);
                }
            }
            return $payment->fresh();
        });
    }
}
