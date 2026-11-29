<?php

namespace App\Console\Commands;

use App\Models\Applicant;
use App\Services\JanataPayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReconcilePayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:reconcile';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry unfinished payment records and re-check payments left pending at the gateway';

    /**
     * Execute the console command.
     */
    public function handle(JanataPayService $svc): int
    {
        // 1. Gateway confirmed the money, but the invoice/items are not written yet
        DB::table('gateway_payment_attempts')
            ->where('status', 'success')->whereNotNull('verified_at')
            ->whereIn('reconciliation_status', ['pending', 'failed'])
            ->where('reconciliation_attempts', '<', 10)
            ->pluck('id')
            ->each(fn ($id) => $svc->reconcile($id));

        // 2. Browser was closed on the gateway page: ask the gateway what happened
        DB::table('gateway_payment_attempts')
            ->where('status', 'pending')
            ->whereBetween('created_at', [now()->subDay(), now()->subMinutes(15)])
            ->pluck('reference_id')
            ->each(function ($ref) use ($svc) {
                try {
                    $r = $svc->verifyAndSave($ref);

                    // Gateway says it failed or was cancelled: remove the unpaid application
                    if (in_array($r['status'], ['failed', 'cancelled'], true)
                        && ($r['payment_type'] ?? null) === 'application_fee') {
                        Applicant::find($r['applicant_id'])?->discardUnpaid();
                    }
                } catch (\Throwable $e) {
                    Log::warning('payments:reconcile could not verify', ['ref' => $ref, 'error' => $e->getMessage()]);
                }
            });

        return self::SUCCESS;
    }
}
