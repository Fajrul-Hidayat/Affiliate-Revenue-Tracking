<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BUSINESS RULE: SUM(amount WHERE type='percentage' AND affiliate_account_id=X AND deleted_at IS NULL) <= 100
     * This constraint is enforced at the application layer (CommissionRuleValidator), NOT at DB level.
     *
     * NOTE: payee_user_id uses RESTRICT (not cascade) to preserve financial history
     *       when a user is soft-deleted.
     */
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('affiliate_account_id')
                ->constrained('affiliate_accounts')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('payee_user_id');
            $table->foreign('payee_user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete(); // Preserve commission history
            $table->enum('payee_role', ['affiliate', 'referrer', 'manager', 'admin']);
            $table->enum('type', ['percentage', 'fixed']);
            $table->decimal('amount', 8, 4); // % value (e.g. 50.0000) or fixed EUR amount
            $table->smallInteger('priority')->unsigned()->default(1);
            $table->softDeletes();
            $table->timestamps();

            $table->index('affiliate_account_id');
            $table->index('payee_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
