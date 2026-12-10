<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a user avatar URL is only returned when its file exists', function () {
    Storage::fake('public');

    $user = User::factory()->create([
        'avatar_path' => 'avatars/author.webp',
    ]);

    expect($user->getFilamentAvatarUrl())->toBeNull();

    Storage::disk('public')->put($user->avatar_path, 'avatar');

    expect($user->getFilamentAvatarUrl())
        ->toBe(Storage::disk('public')->url($user->avatar_path));
});
