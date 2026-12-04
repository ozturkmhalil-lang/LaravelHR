<?php

namespace App\Mail;

use App\Models\LeavePlanPeriod;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeavePlanPeriodOpened extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LeavePlanPeriod $period) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->period->title . ' — Plan Girişi Başladı',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.leave-plan-opened',
            with: ['period' => $this->period],
        );
    }
}
