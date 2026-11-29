<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\PaymentInfo;
use App\Services\JanataPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function success(Request $request, JanataPayService $gateway): View
    {
        return $this->handle($request, 'success', $gateway);
    }

    public function failure(Request $request, JanataPayService $gateway): View
    {
        return $this->handle($request, 'failure', $gateway);
    }

    public function cancel(Request $request, JanataPayService $gateway): View
    {
        return $this->handle($request, 'cancel', $gateway);
    }

    /**
     * All three callbacks end up here. $outcome is only where the gateway sent the browser;
     * the page shown is decided by what JanataPay says when we verify.
     */
    private function handle(Request $request, string $outcome, JanataPayService $gateway): View
    {
        $refId = trim((string) $request->query('refid', ''));
        if ($refId === '') {
            abort(400, 'Missing payment reference.');
        }

        $exists = DB::table('gateway_payment_attempts')->where('reference_id', $refId)->exists();
        if (! $exists) {
            abort(404, 'Payment record not found.');
        }

        // Safe to run again if the user refreshes: verifyAndSave() is idempotent.
        try {
            $result = $gateway->verifyAndSave($refId);
        } catch (Throwable $e) {
            // Never log tokens, keys or passwords.
            Log::error('JanataPay callback verification failed', [
                'reference_id' => $refId,
                'error'        => $e->getMessage(),
            ]);

            return view('payment.failure', [
                'pending' => true,
                'refid'   => $refId,
                'message' => 'আপনার পেমেন্টের তথ্য যাচাই করা হচ্ছে। টাকা কাটা হয়ে থাকলে পুনরায় পেমেন্ট করবেন না। কিছুক্ষণ পর আবেদনের অবস্থা পেজ থেকে দেখুন।',
            ]);
        }

        $status = $result['status'];

        // Money verified. Show success even if the invoice is still being prepared.
        if ($status === 'success') {
            $attempt = DB::table('gateway_payment_attempts')->where('reference_id', $refId)->first();

            return view('payment.success', [
                'refid'      => $refId,
                'attempt'    => $attempt,                                              // amount, ft_number, payment_type
                'applicant'  => Applicant::find($result['applicant_id']),
                'invoice'    => PaymentInfo::with('items')->find($result['payment_info_id'] ?? null),  // null until reconciled
                'reconciled' => $result['reconciled'] ?? false,
            ]);
        }

        // Gateway has not decided yet: keep everything, do not delete anything.
        if ($status === 'pending') {
            return view('payment.failure', [
                'pending' => true,
                'refid'   => $refId,
                'message' => 'আপনার পেমেন্ট এখনো প্রক্রিয়াধীন। টাকা কাটা হয়ে থাকলে পুনরায় পেমেন্ট করবেন না।',
            ]);
        }

        // failed or cancelled: an unpaid new application is removed so the user can apply again
        if (($result['payment_type'] ?? null) === 'application_fee') {
            Applicant::find($result['applicant_id'])?->discardUnpaid();
        }

        // A cancel click can come back from the gateway as "failed", so use the route as well
        if ($status === 'cancelled' || $outcome === 'cancel') {
            return view('payment.cancel', ['refid' => $refId,'paymentType' => $result['payment_type'] ?? null,]);
        }

        return view('payment.failure', [
            'pending' => false,
            'refid'   => $refId,
            'paymentType' => $result['payment_type'] ?? null,
            'message' => 'দুঃখিত, আপনার পেমেন্ট সফল হয়নি। অনুগ্রহ করে নতুন করে আবেদন করুন।',
        ]);
    }
}