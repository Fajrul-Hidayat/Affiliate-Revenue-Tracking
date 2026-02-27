<?php

namespace App\Mail;

use App\Models\PostbackLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * RevenueReceivedMail
 *
 * Sent to admin(s) when a postback is received and revenue has been distributed.
 */
class RevenueReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PostbackLog $postbackLog,
        public readonly array       $distributions,
    ) {}

    public function envelope(): Envelope
    {
        $amount = number_format((float) $this->postbackLog->revenue_amount_eur, 2);
        return new Envelope(
            subject: "Revenue Received: €{$amount} EUR",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.revenue_received',
            with: [
                'log'      => $this->postbackLog,
                'dists'    => $this->distributions,
                'appName'  => config('app.name', 'Affiliate Revenue Tracker'),
                'appUrl'   => config('app.url', 'http://localhost:5173'),
            ],
        );
    }
}
