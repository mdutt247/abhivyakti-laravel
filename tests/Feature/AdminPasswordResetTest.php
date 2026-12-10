<?php

use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the admin login exposes the password reset request page', function () {
    $this->get(route('filament.admin.auth.password-reset.request'))
        ->assertOk();
});

test('an admin user can request a password reset link', function () {
    Notification::fake();

    $user = User::factory()->create([
        'role' => 'admin',
    ]);

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request')
        ->assertHasNoFormErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('password reset email uses the publication branding', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $notification = new ResetPassword('test-token');
    $notification->url = 'https://example.test/admin/password-reset/reset?token=test-token';

    $html = (string) $notification->toMail($user)->render();

    expect($html)
        ->toContain(config('publication.name'))
        ->toContain(config('publication.tagline'))
        ->toContain(asset(config('publication.email.logo')))
        ->toContain(config('publication.email.primary_color'))
        ->toContain(config('publication.contact_email'));
});
