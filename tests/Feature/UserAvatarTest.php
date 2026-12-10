<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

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

test('an administrator can save an uploaded user avatar', function () {
    Storage::fake('public');

    $administrator = User::factory()->create(['role' => 'admin']);
    $author = User::factory()->create(['role' => 'author']);

    Livewire::actingAs($administrator)
        ->test(EditUser::class, ['record' => $author->getKey()])
        ->fillForm([
            'avatar_path' => UploadedFile::fake()->image('author.jpg'),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $author->refresh();

    expect($author->avatar_path)->not->toBeNull();
    Storage::disk('public')->assertExists($author->avatar_path);
});
