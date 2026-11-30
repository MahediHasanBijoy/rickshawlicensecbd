<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_infos', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);

            $table->foreign('applicant_id')
                ->references('id')
                ->on('applicants')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_infos', function (Blueprint $table) {
            $table->dropForeign(['applicant_id']);

            // Restore the original foreign-key behavior here.
            // For example, if the original behavior was CASCADE:
            $table->foreign('applicant_id')
                ->references('id')
                ->on('applicants')
                ->cascadeOnDelete();
        });
    }
};
