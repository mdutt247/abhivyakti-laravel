<?php

use App\Notifications\ProductionFailureNotification;
use App\Services\ProductionFailureReporter;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

test('production failures include a stable server identity in email subject and body', function () {
    Notification::fake();
    $this->app->detectEnvironment(fn (): string => 'production');
    config([
        'app.name' => 'Abhivyakti',
        'monitoring.server_identity' => 'abhivyakti-production-web-01',
        'monitoring.failure_email.enabled' => true,
        'monitoring.failure_email.to' => 'operations@example.test',
    ]);

    app(ProductionFailureReporter::class)->report(new RuntimeException('Database unavailable'));

    Notification::assertSentOnDemand(
        ProductionFailureNotification::class,
        function (ProductionFailureNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routeNotificationFor('mail') === 'operations@example.test'
                && $mail->subject === '[Abhivyakti] Production failure on abhivyakti-production-web-01'
                && collect($mail->introLines)->contains('Server identity: abhivyakti-production-web-01')
                && collect($mail->introLines)->contains('Message: Database unavailable');
        },
    );
});

test('failure emails are not sent outside production', function () {
    Notification::fake();
    config([
        'app.env' => 'testing',
        'monitoring.server_identity' => 'test-node',
        'monitoring.failure_email.enabled' => true,
        'monitoring.failure_email.to' => 'operations@example.test',
    ]);

    app(ProductionFailureReporter::class)->report(new RuntimeException('Expected test failure'));

    Notification::assertNothingSent();
});

test('failure emails require an explicit recipient', function () {
    Notification::fake();
    $this->app->detectEnvironment(fn (): string => 'production');
    config([
        'monitoring.server_identity' => 'abhivyakti-production-web-01',
        'monitoring.failure_email.enabled' => true,
        'monitoring.failure_email.to' => null,
    ]);

    app(ProductionFailureReporter::class)->report(new RuntimeException('Expected configuration failure'));

    Notification::assertNothingSent();
});
