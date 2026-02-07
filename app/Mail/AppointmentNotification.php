<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Appointment $appointment,
        public string $type
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->type) {
            'created' => 'Appointment created',
            'updated' => 'Appointment updated',
            'moved' => 'Appointment moved',
            'canceled' => 'Appointment canceled',
            'done' => 'Appointment completed',
            'reminder_24h' => 'Appointment reminder (24h)',
            'reminder_2h' => 'Appointment reminder (2h)',
            default => 'Appointment update',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.appointment-notification'
        );
    }
}
