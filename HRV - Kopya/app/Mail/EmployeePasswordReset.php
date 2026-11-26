<?php

namespace App\Mail;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmployeePasswordReset extends Mailable
{
    use Queueable, SerializesModels;

    public $employee;
    public $token;

    public function __construct(Employee $employee, $token)
    {
        $this->employee = $employee;
        $this->token = $token;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'HR Vision - Şifre Sıfırlama Talebi',
        );
    }

    public function content(): Content
    {
        $url = url('/employee/reset-password/' . $this->token . '?email=' . urlencode($this->employee->email));

        return new Content(
            view: 'emails.employee-reset-password',
            with: [
                'url' => $url,
                'employeeName' => $this->employee->first_name,
            ],
        );
    }
}
