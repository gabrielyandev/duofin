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
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('recurring_transaction_id')
                ->nullable()
                ->after('installment_group_id')
                ->constrained('recurring_transactions')
                ->nullOnDelete();

            $table->index(['recurring_transaction_id', 'due_date'], 'tx_recurring_due_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('tx_recurring_due_idx');
            $table->dropConstrainedForeignId('recurring_transaction_id');
        });
    }
};
