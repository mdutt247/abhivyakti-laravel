<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('new posts use literary editorial formats', function () {
    expect(array_keys(Post::TYPES))->toBe([
        'creative-work',
        'essay',
        'review',
        'interview',
        'editorial',
        'announcement',
    ]);

    $post = Post::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'A literary work',
        'slug' => 'a-literary-work',
        'content' => 'Body',
    ]);

    expect($post->post_type)->toBe('creative-work');
});

test('content format labels follow the selected language', function () {
    app()->setLocale('en');
    expect(Post::typeOptions()['creative-work'])->toBe('Creative Work')
        ->and(Post::typeOptions()['review'])->toBe('Review');

    app()->setLocale('hi');
    expect(Post::typeOptions()['creative-work'])->toBe('रचना')
        ->and(Post::typeOptions()['review'])->toBe('समीक्षा');
});

test('legacy post type archive links remain readable', function () {
    $post = Post::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Legacy analysis',
        'slug' => 'legacy-analysis',
        'post_type' => 'analysis',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->get(route('post-type.show', 'analysis'))
        ->assertOk()
        ->assertSee($post->title);
});
