<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No soft deletes — historical rates are immutable.
     * Only add new rows; never modify past rates.
     */
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->char('currency_from', 3); // ISO 4217, e.g. 'USD', 'GBP'
            $table->char('currency_to', 3)->default('EUR');
            $table->decimal('rate', 15, 6); // How many EUR = 1 unit of currency_from
            $table->date('rate_date');
            $table->string('source', 50)->nullable(); // e.g. 'open_exchange_rates'
            $table->timestamps();

            // Prevent duplicate rates for same currency pair on same date
            $table->unique(['currency_from', 'currency_to', 'rate_date']);
            // Composite index for fast lookup: currency_from + date
            $table->index(['currency_from', 'rate_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
