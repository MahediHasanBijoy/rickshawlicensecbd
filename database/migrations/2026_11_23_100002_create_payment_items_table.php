<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_info_id')->constrained('payment_infos')->cascadeOnDelete();

            // application_fee | yearly_fee | security_fee | tax | vat | security_refund | yearly_fee_refund ...
            $table->string('fee_type', 40);
            $table->decimal('amount', 12, 2);        // always positive; the parent's type says payment or refund
            $table->date('fee_date')->nullable();    // old data has a separate date per fee
            $table->string('description')->nullable();

            $table->timestamps();

            $table->unique(['payment_info_id', 'fee_type']);   // one line per fee type per invoice
            $table->index('fee_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_items');
    }
};
