<?php

namespace App\Mail;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class ChecklistReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Employee $employee,
        public string $typeTitle,
        public Collection $missingItems
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->typeTitle . ' — Eksik Belge Hatırlatması',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.checklist-reminder',
            with: [
                'employee'     => $this->employee,
                'typeTitle'    => $this->typeTitle,
                'missingItems' => $this->missingItems,
            ],
        );
    }
}
