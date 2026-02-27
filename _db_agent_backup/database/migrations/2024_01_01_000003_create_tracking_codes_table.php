<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_codes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('affiliate_account_id')
                ->constrained('affiliate_accounts')
                ->cascadeOnDelete();
            $table->string('code', 100)->unique(); // Critical: O(1) postback lookup
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index('affiliate_account_id');
            $table->index('is_active');
            // Note: unique('code') already creates an index — no separate index needed
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_codes');
    }
};
