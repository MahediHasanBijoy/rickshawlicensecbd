<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();

            $table->string('invoice_no', 100);
            // payment = money received, refund = money returned
            $table->enum('type', ['payment', 'refund'])->default('payment');
            // pending -> success | failed | cancelled   (refund rows are normally just 'success')
            $table->enum('status', ['pending', 'success', 'failed', 'cancelled'])->default('pending');

            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('BDT');
            $table->date('payment_date')->nullable();
            $table->string('ref_id', 100)->nullable();            // refid sent to / returned by the gateway
            $table->string('transaction_id', 100)->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('payment_url_expires_at')->nullable();
            $table->json('gateway_response')->nullable();         // verified response, for audit

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // old data: one invoice appears once as payment and once as refund; new data: one row per invoice
            $table->unique(['invoice_no', 'type']);
            $table->unique('ref_id');
            $table->index(['applicant_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_infos');
    }
};
