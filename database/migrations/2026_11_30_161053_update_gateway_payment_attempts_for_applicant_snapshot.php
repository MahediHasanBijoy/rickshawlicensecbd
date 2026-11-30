
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_payment_attempts', function (Blueprint $table) {
            // Allow attempts to remain after applicant deletion
            $table->dropForeign(['applicant_id']);

            $table->unsignedBigInteger('applicant_id')
                ->nullable()
                ->change();

            $table->foreign('applicant_id')
                ->references('id')
                ->on('applicants')
                ->nullOnDelete();

            // Store applicant details as a snapshot
            $table->json('applicant_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gateway_payment_attempts', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);

            $table->dropColumn('applicant_snapshot');

            $table->unsignedBigInteger('applicant_id')
                ->nullable(false)
                ->change();

            $table->foreign('applicant_id')
                ->references('id')
                ->on('applicants')
                ->cascadeOnDelete(); // Restore only if this was the original behavior
        });
    }
};
