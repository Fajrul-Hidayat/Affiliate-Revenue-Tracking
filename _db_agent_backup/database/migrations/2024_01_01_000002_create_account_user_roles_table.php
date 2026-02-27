<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_user_roles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('affiliate_account_id')
                ->constrained('affiliate_accounts')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->enum('role', ['affiliate', 'manager', 'referrer']);
            $table->timestamps();

            // One user can have only one role per account
            $table->unique(['affiliate_account_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_user_roles');
    }
};
