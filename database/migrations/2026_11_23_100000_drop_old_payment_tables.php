<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the old four-table payment design (children first, payment_infos last).
 * The legacy `payments` table is NOT touched - the import migration reads from it.
 * TAKE A DATABASE BACKUP BEFORE RUNNING.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (['fee_refunds', 'yearly_fees', 'security_fees', 'application_fees', 'payment_infos'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        throw new RuntimeException('Irreversible. Restore from the database backup.');
    }
};
