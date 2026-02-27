<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No soft deletes — financial records are immutable.
     * Corrections must be done via reversal entries (new rows with negative amounts).
     *
     * Net Profit Formula:
     *   Admin Profit = SUM(share_amount_eur WHERE payee_role = 'admin')
     *                = gross_revenue_eur - SUM(share_amount_eur WHERE payee_role IN ('affiliate','referrer','manager'))
     */
    public function up(): void
    {
        Schema::create('revenue_distributions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('postback_log_id');
            $table->foreign('postback_log_id')
                ->references('id')
                ->on('postback_logs')
                ->restrictOnDelete();
            $table->unsignedBigInteger('affiliate_account_id');
            $table->foreign('affiliate_account_id')
                ->references('id')
                ->on('affiliate_accounts')
                ->restrictOnDelete();
            $table->unsignedBigInteger('payee_user_id');
            $table->foreign('payee_user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete(); // Preserve financial records if user soft-deleted
            $table->enum('payee_role', ['affiliate', 'referrer', 'manager', 'admin']);
            $table->decimal('gross_revenue_eur', 15, 4);  // Total gross for this postback
            $table->decimal('share_percentage', 8, 4);    // Actual % applied
            $table->decimal('share_amount_eur', 15, 4);   // Calculated payout
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->index('postback_log_id');
            $table->index(['affiliate_account_id', 'calculated_at']);
            $table->index(['payee_user_id', 'calculated_at']);
            $table->index('payee_role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_distributions');
    }
};
