<?php

use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function migrationTestPng(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
}

test('wordpress media migrates to dated webp folders and retains a private backup', function () {
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('media/wordpress/77.png', migrationTestPng());
    Storage::disk('public')->put('media/thumbs/2026/11/old.webp', migrationTestPng());

    $author = User::factory()->create();
    $media = Media::withoutEvents(fn () => Media::query()->create([
        'user_id' => $author->id,
        'file_name' => 'flower.png',
        'file_path' => 'media/wordpress/77.png',
        'thumbnail_path' => 'media/thumbs/2026/11/old.webp',
        'mime_type' => 'image/png',
        'file_size' => strlen(migrationTestPng()),
        'media_type' => 'image',
    ]));

    $post = Post::query()->create([
        'user_id' => $author->id,
        'featured_media_id' => $media->id,
        'title' => 'Dated work',
        'slug' => 'dated-work',
        'content' => '<img src="/storage/media/wordpress/77.png">',
        'status' => 'published',
        'published_at' => '2025-06-05 08:00:00',
    ]);

    $this->artisan('media:migrate-wordpress')->assertSuccessful();

    $media->refresh();
    $post->refresh();

    expect($media->file_path)->toBe('media/2025/06/77-flower.webp')
        ->and($media->thumbnail_path)->toBe('media/thumbs/2025/06/77-flower.webp')
        ->and($media->mime_type)->toBe('image/webp')
        ->and($post->content)->toContain('media/2025/06/77-flower.webp');

    Storage::disk('public')->assertExists($media->file_path);
    Storage::disk('public')->assertExists($media->thumbnail_path);
    Storage::disk('public')->assertMissing('media/wordpress/77.png');
    expect(Storage::disk('local')->allFiles('media-migration-backups'))->not->toBeEmpty();
});

test('wordpress media migration dry run leaves files and records unchanged', function () {
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('media/wordpress/88.png', migrationTestPng());

    $media = Media::withoutEvents(fn () => Media::query()->create([
        'file_name' => 'untouched.png',
        'file_path' => 'media/wordpress/88.png',
        'mime_type' => 'image/png',
        'file_size' => strlen(migrationTestPng()),
        'media_type' => 'image',
    ]));

    $this->artisan('media:migrate-wordpress', ['--dry-run' => true])->assertSuccessful();

    expect($media->fresh()->file_path)->toBe('media/wordpress/88.png');
    Storage::disk('public')->assertExists('media/wordpress/88.png');
    expect(Storage::disk('local')->allFiles('media-migration-backups'))->toBeEmpty();
});
