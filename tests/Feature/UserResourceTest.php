<?php

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the users table supports legacy users without a slug', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $legacyUser = User::factory()->create(['slug' => '']);

    $this->actingAs($admin)
        ->get(UserResource::getUrl('index'))
        ->assertOk()
        ->assertSee(UserResource::getUrl('edit', ['record' => $legacyUser->id]));

    expect(UserResource::getUrl('edit', ['record' => $legacyUser->id]))
        ->toEndWith("/admin/users/{$legacyUser->id}/edit");
});
