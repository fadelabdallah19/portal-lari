<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationPaid extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'E-ticket '.$this->registration->event->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail/registration-paid',
            with: [
                'registration' => $this->registration,
                'ticketUrl' => route('tickets.show', $this->registration),
            ],
        );
    }
}
