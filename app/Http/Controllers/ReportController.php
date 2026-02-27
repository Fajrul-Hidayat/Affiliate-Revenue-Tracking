<?php

namespace App\Http\Controllers;

use App\Console\Commands\GenerateWeeklyReportCommand;
use App\Models\WeeklyReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ReportController (Admin only — enforced at route level)
 */
class ReportController extends Controller
{
    /** GET /api/v1/reports/weekly */
    public function index(Request $request): JsonResponse
    {
        $reports = WeeklyReport::orderByDesc('week_start')
            ->paginate($request->query('per_page', 25));

        return response()->json(['success' => true, 'data' => $reports]);
    }

    /**
     * GET /api/v1/reports/weekly/{id}/download
     * Streams the PDF file from storage.
     */
    public function download(int $id): StreamedResponse|JsonResponse
    {
        $report = WeeklyReport::findOrFail($id);

        if ($report->status !== 'generated' || !$report->file_path) {
            return response()->json([
                'success'    => false,
                'error_code' => 'REPORT_NOT_READY',
                'message'    => 'Report PDF is not yet generated.',
            ], 404);
        }

        if (!Storage::disk('local')->exists($report->file_path)) {
            return response()->json([
                'success'    => false,
                'error_code' => 'FILE_NOT_FOUND',
                'message'    => 'Report file not found on disk.',
            ], 404);
        }

        $filename = basename($report->file_path);

        return Storage::disk('local')->download($report->file_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * POST /api/v1/reports/generate
     * Manually trigger report generation for a given week.
     */
    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'week_start' => 'sometimes|date_format:Y-m-d',
            'week_end'   => 'sometimes|date_format:Y-m-d|after_or_equal:week_start',
        ]);

        $cmd = new GenerateWeeklyReportCommand();
        $cmd->setLaravel(app());

        try {
            // Run synchronously in this request
            \Artisan::call('reports:generate-weekly');

            return response()->json([
                'success' => true,
                'message' => 'Report generation initiated.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success'    => false,
                'error_code' => 'GENERATION_FAILED',
                'message'    => $e->getMessage(),
            ], 500);
        }
    }
}
