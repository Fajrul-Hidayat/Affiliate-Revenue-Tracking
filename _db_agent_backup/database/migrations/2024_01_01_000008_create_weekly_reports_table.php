<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No soft deletes — report metadata is historical, managed by status enum.
     * UNIQUE(week_start, week_end) prevents duplicate report generation per week.
     */
    public function up(): void
    {
        Schema::create('weekly_reports', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->date('week_start'); // Monday of the reporting week
            $table->date('week_end');   // Sunday of the reporting week
            $table->string('file_path', 500)->nullable();
            $table->unsignedInteger('file_size_kb')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->enum('status', ['pending', 'generated', 'failed'])->default('pending');
            $table->timestamps();

            $table->unique(['week_start', 'week_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_reports');
    }
};
