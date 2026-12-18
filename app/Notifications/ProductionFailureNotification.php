<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductionFailureNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $serverIdentity,
        public readonly string $environment,
        public readonly string $exceptionClass,
        public readonly string $exceptionMessage,
        public readonly string $location,
        public readonly string $requestSummary,
        public readonly string $occurredAt,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject(sprintf(
                '[%s] Production failure on %s',
                config('app.name'),
                $this->serverIdentity,
            ))
            ->greeting('Production failure detected')
            ->line('Server identity: '.$this->serverIdentity)
            ->line('Environment: '.$this->environment)
            ->line('Exception: '.$this->exceptionClass)
            ->line('Message: '.$this->exceptionMessage)
            ->line('Location: '.$this->location)
            ->line('Request: '.$this->requestSummary)
            ->line('Occurred at: '.$this->occurredAt)
            ->line('Review the application logs for the complete trace.');
    }
}
