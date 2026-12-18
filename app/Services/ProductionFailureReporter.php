<?php

namespace App\Services;

use App\Notifications\ProductionFailureNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class ProductionFailureReporter
{
    public function report(Throwable $exception): void
    {
        if (! app()->environment('production') || ! config('monitoring.failure_email.enabled')) {
            return;
        }

        $recipient = config('monitoring.failure_email.to');

        if (blank($recipient)) {
            return;
        }

        $identity = $this->serverIdentity();

        try {
            Notification::route('mail', $recipient)->notify(new ProductionFailureNotification(
                serverIdentity: $identity,
                environment: app()->environment(),
                exceptionClass: $exception::class,
                exceptionMessage: Str::limit(Str::squish($exception->getMessage()), 1000),
                location: $exception->getFile().':'.$exception->getLine(),
                requestSummary: app()->runningInConsole()
                    ? 'CLI'
                    : request()->method().' '.request()->url(),
                occurredAt: now()->toIso8601String(),
            ));
        } catch (Throwable $notificationFailure) {
            Log::error('Unable to send production failure notification.', [
                'server_identity' => $identity,
                'notification_exception' => $notificationFailure::class,
                'notification_message' => $notificationFailure->getMessage(),
            ]);
        }
    }

    private function serverIdentity(): string
    {
        $identity = Str::limit(
            Str::squish((string) config('monitoring.server_identity')),
            80,
            '',
        );

        return $identity !== '' ? $identity : 'unconfigured-server';
    }
}
