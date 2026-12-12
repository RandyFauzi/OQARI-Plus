<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SystemErrorAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(public array $context) {}

    public function envelope(): Envelope
    {
        $shortClass = class_basename((string) ($this->context['exception_class'] ?? 'Exception'));
        $shopName = $this->context['shop_name'] ?: 'Platform';
        $location = ($this->context['app_frame'] ?: (($this->context['file'] ?? '').':'.($this->context['line'] ?? 0)));

        return new Envelope(
            subject: sprintf('[OQARI BUG] %s | %s (%s)', $shortClass, $shopName, $location),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.system-error-alert',
            with: ['context' => $this->context],
        );
    }
}
