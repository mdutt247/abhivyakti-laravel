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
