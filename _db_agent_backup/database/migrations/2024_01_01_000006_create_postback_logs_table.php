<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No soft deletes — postback logs are immutable audit records.
     * tracking_code_id uses RESTRICT to prevent deleting a code that has logs.
     * exchange_rate_id is nullable — NULL when currency is already EUR.
     */
    public function up(): void
    {
        Schema::create('postback_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tracking_code_id');
            $table->foreign('tracking_code_id')
                ->references('id')
                ->on('tracking_codes')
                ->restrictOnDelete(); // Preserve audit trail
            $table->decimal('revenue_amount', 15, 4); // Original amount from network
            $table->char('currency', 3);              // e.g. 'USD', 'EUR'
            $table->decimal('revenue_amount_eur', 15, 4)->nullable(); // After conversion
            $table->unsignedBigInteger('exchange_rate_id')->nullable();
            $table->foreign('exchange_rate_id')
                ->references('id')
                ->on('exchange_rates')
                ->restrictOnDelete();
            $table->string('click_id', 255)->nullable(); // From ad network
            $table->json('raw_payload');                 // Full query string
            $table->ipAddress('ip_address')->nullable();
            $table->boolean('is_valid')->default(false);     // Passed secret check
            $table->boolean('is_processed')->default(false); // Distribution calculated
            $table->timestamp('received_at');
            $table->timestamps();

            // Composite indexes for time-series queries and processing queue
            $table->index(['tracking_code_id', 'received_at']);
            $table->index(['is_processed', 'is_valid']);
            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postback_logs');
    }
};
