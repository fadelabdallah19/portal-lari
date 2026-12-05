<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReviewStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $reviewableName,
        public string $reviewableType,
        public string $statusLabel,
        public ?string $reviewNote,
        public string $dashboardUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Status '.$this->reviewableType.' '.$this->reviewableName.': '.$this->statusLabel,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.review-status',
            with: [
                'recipientName' => $this->recipientName,
                'reviewableName' => $this->reviewableName,
                'reviewableType' => $this->reviewableType,
                'statusLabel' => $this->statusLabel,
                'reviewNote' => $this->reviewNote,
                'dashboardUrl' => $this->dashboardUrl,
            ],
        );
    }
}
