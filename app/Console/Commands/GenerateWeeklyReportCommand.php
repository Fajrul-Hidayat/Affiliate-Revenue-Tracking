<?php

namespace App\Console\Commands;

use App\Models\WeeklyReport;
use App\Models\User;
use App\Mail\ReportGeneratedMail;
use App\Services\RevenueReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * GenerateWeeklyReportCommand
 *
 * Generates a PDF revenue report for the current (or previous) week.
 * Schedule: every Monday at 08:00 (previous week's data)
 *
 * Usage: php artisan reports:generate-weekly
 */
class GenerateWeeklyReportCommand extends Command
{
    protected $signature   = 'reports:generate-weekly';
    protected $description = 'Generate the weekly PDF revenue report';

    public function __construct(private readonly RevenueReportService $revenueService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        // Use the PREVIOUS week (since this runs on Monday morning)
        $weekStart = now()->subWeek()->startOfWeek()->toDateString();
        $weekEnd   = now()->subWeek()->endOfWeek()->toDateString();

        $this->info("Generating report for week: {$weekStart} → {$weekEnd}");

        $report = WeeklyReport::firstOrCreate(
            ['week_start' => $weekStart, 'week_end' => $weekEnd],
            ['status'     => 'pending']
        );

        if ($report->status === 'generated') {
            $this->warn('Report for this week already exists. Skipping.');
            return self::SUCCESS;
        }

        try {
            // Gather aggregated data
            $data = $this->revenueService->getSummaryForPeriod($weekStart, $weekEnd);

            // Generate PDF
            $pdf = PDF::loadView('reports.weekly', [
                'data'   => $data,
                'period' => compact('weekStart', 'weekEnd'),
            ]);

            $filename = "weekly_report_{$weekStart}_{$weekEnd}.pdf";
            $path     = "reports/{$filename}";

            Storage::disk('local')->put($path, $pdf->output());

            $report->update([
                'file_path'    => $path,
                'file_size_kb' => (int) (Storage::disk('local')->size($path) / 1024),
                'generated_at' => now(),
                'status'       => 'generated',
            ]);

            $this->info("Report generated: {$filename}");

            // Notify all active admins by email
            try {
                $admins = User::where('role', 'admin')->where('is_active', true)->get();
                foreach ($admins as $admin) {
                    Mail::to($admin->email)->queue(new ReportGeneratedMail($report->fresh()));
                }
                $this->info("Notification sent to {$admins->count()} admin(s).");
            } catch (\Throwable $mailErr) {
                // Non-fatal — report was still generated
                $this->warn("Email notification failed: " . $mailErr->getMessage());
            }

            return self::SUCCESS;

        } catch (\Throwable $e) {
            $report->update(['status' => 'failed']);
            $this->error("Report generation failed: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
