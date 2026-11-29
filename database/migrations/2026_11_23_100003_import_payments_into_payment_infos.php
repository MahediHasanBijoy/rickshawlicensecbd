<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies the legacy `payments` table (one wide row per applicant) into payment_infos + payment_items.
 * One-way. The `payments` table is left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['payments', 'payment_infos', 'payment_items', 'applicants', 'users'] as $t) {
            if (!Schema::hasTable($t)) {
                throw new RuntimeException("Required table '{$t}' does not exist.");
            }
        }
        if (DB::table('payment_infos')->exists()) {
            throw new RuntimeException('payment_infos already has rows. Import stopped to avoid duplicates.');
        }

        $userIds = DB::table('users')->pluck('id')->flip();
        $user    = fn ($id) => ($id && isset($userIds[$id])) ? (int) $id : null;
        $isPaid  = fn ($v) => in_array(strtolower(trim((string) $v)), ['yes', 'paid'], true);

        DB::transaction(function () use ($user, $isPaid) {
            DB::table('payments')->orderBy('id')->chunkById(500, function ($rows) use ($user, $isPaid) {
                foreach ($rows as $p) {

                    // ---------- PAYMENT: only the fees that were really paid ----------
                    $items = [];

                    if ($p->fee > 0 && $isPaid($p->fee_paid)) {
                        $items[] = ['application_fee', $p->fee, $p->fee_date];
                    }
                    if ($p->yearly_fee_paid > 0) {
                        $items[] = ['yearly_fee', $p->yearly_fee_paid, $p->yearly_fee_date];   // covers old "partial"
                    }
                    if ($p->security_fee > 0 && $isPaid($p->security_paid)) {
                        $items[] = ['security_fee', $p->security_fee, $p->security_fee_date];
                    }

                    $status = 'success';
                    if (!$items) {                       // nothing paid yet -> keep as a pending invoice
                        $status = 'pending';
                        if ($p->fee > 0) {
                            $items[] = ['application_fee', $p->fee, $p->fee_date];
                        }
                    }

                    $sum   = array_sum(array_column($items, 1));
                    $total = ($status === 'success' && $p->total_paid > 0) ? $p->total_paid : $sum;

                    $paymentInfoId = DB::table('payment_infos')->insertGetId([
                        'applicant_id' => $p->applicant_id,
                        'invoice_no'   => $p->invoice_no,
                        'type'         => 'payment',
                        'status'       => $status,
                        'total_amount' => $total,
                        'payment_date' => $p->payment_date,
                        'created_by'   => $user($p->created_by),
                        'updated_by'   => $user($p->updated_by),
                        'created_at'   => $p->created_at,
                        'updated_at'   => $p->updated_at,
                    ]);

                    foreach ($items as [$type, $amount, $date]) {
                        DB::table('payment_items')->insert([
                            'payment_info_id' => $paymentInfoId,
                            'fee_type'        => $type,
                            'amount'          => $amount,
                            'fee_date'        => $date,
                            'created_at'      => $p->created_at,
                            'updated_at'      => $p->updated_at,
                        ]);
                    }

                    // ---------- REFUND: same invoice_no, type = refund ----------
                    $refunds = [];
                    if ($p->is_yearly_fee_refund && $p->yearly_fee_refund > 0) {
                        $refunds[] = ['yearly_fee_refund', $p->yearly_fee_refund, $p->yearly_fee_refund_date, $user($p->yearly_fee_refund_by)];
                    }
                    if ($p->is_security_refund && $p->security_fee_refund > 0) {
                        $refunds[] = ['security_refund', $p->security_fee_refund, $p->security_fee_refund_date, $user($p->security_fee_refund_by)];
                    }

                    if ($refunds) {
                        $refundId = DB::table('payment_infos')->insertGetId([
                            'applicant_id' => $p->applicant_id,
                            'invoice_no'   => $p->invoice_no,
                            'type'         => 'refund',
                            'status'       => 'success',
                            'total_amount' => array_sum(array_column($refunds, 1)),
                            'payment_date' => collect($refunds)->pluck(2)->filter()->min(),   // earliest refund date
                            'created_by'   => collect($refunds)->pluck(3)->filter()->first(),
                            'created_at'   => $p->created_at,
                            'updated_at'   => $p->updated_at,
                        ]);

                        foreach ($refunds as [$type, $amount, $date]) {
                            DB::table('payment_items')->insert([
                                'payment_info_id' => $refundId,
                                'fee_type'        => $type,
                                'amount'          => $amount,
                                'fee_date'        => $date,
                                'created_at'      => $p->created_at,
                                'updated_at'      => $p->updated_at,
                            ]);
                        }
                    }
                }
            });
        }, 3);
    }

    public function down(): void
    {
        throw new RuntimeException('Irreversible data import. Restore from a backup.');
    }
};
