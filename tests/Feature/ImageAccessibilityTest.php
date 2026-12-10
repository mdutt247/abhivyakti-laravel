<?php

use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('public images never render empty alt text and blank media alt falls back to the work title', function () {
    Storage::fake('public');
    Storage::disk('public')->put('media/fallback.webp', 'image');

    $author = User::factory()->create();
    $media = Media::query()->create([
        'user_id' => $author->id,
        'file_name' => 'fallback.webp',
        'file_path' => 'media/fallback.webp',
        'mime_type' => 'image/webp',
        'file_size' => 5,
        'alt_text' => '',
        'media_type' => 'image',
    ]);

    Post::query()->create([
        'user_id' => $author->id,
        'featured_media_id' => $media->id,
        'title' => 'A work with fallback alt text',
        'slug' => 'work-with-fallback-alt-text',
        'content' => '<p>Body</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $response = $this->withSession(['locale' => 'en'])->get('/')->assertOk();
    $html = $response->getContent();

    $response
        ->assertSee('alt="Abhivyakti multilingual logo with Hindi अ, English D and Urdu ب"', false)
        ->assertSee('alt="A work with fallback alt text"', false);

    expect($html)->not->toMatch('/<img\b[^>]*\balt\s*=\s*["\']\s*["\']/is');

    preg_match_all('/<img\b[^>]*>/is', $html, $images);

    foreach ($images[0] as $image) {
        expect($image)->toMatch('/\balt\s*=/i');
    }
});
