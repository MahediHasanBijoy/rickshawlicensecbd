<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payment_infos', function (Blueprint $table) {
            $table->enum('refund_method', ['cash', 'bank'])
                ->nullable()
                ->after('type');

            $table->string('refund_bank_name')
                ->nullable()
                ->after('refund_method');

            $table->string('refund_reference')
                ->nullable()
                ->after('refund_bank_name');

            $table->text('refund_remarks')
                ->nullable()
                ->after('refund_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_infos', function (Blueprint $table) {
             $table->dropColumn([
                'refund_method',
                'refund_bank_name',
                'refund_reference',
                'refund_remarks',
            ]);
        });
    }
};
