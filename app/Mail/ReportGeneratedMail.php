<?php

namespace App\Mail;

use App\Models\WeeklyReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * ReportGeneratedMail
 *
 * Sent to all active admins when the weekly PDF report is successfully generated.
 */
class ReportGeneratedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly WeeklyReport $report) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Weekly Report Ready: {$this->report->week_start} → {$this->report->week_end}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.report_generated',
            with: [
                'report'   => $this->report,
                'appName'  => config('app.name', 'Affiliate Revenue Tracker'),
                'appUrl'   => config('app.url', 'http://localhost:5173'),
            ],
        );
    }
}
