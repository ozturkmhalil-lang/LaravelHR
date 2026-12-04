<?php

namespace App\Mail;

use App\Models\Leave;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaveDocumentReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Leave $leave)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Islak İmzalı İzin Belgesi Hatırlatması',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.leave-document-reminder',
            with: ['leave' => $this->leave],
        );
    }
}
