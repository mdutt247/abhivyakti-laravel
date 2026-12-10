<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('post pages provide sharing and deterministic published post navigation', function () {
    $author = User::factory()->create();
    $publishedAt = now()->startOfSecond();

    $previous = Post::create([
        'user_id' => $author->id,
        'title' => 'Previous published poem',
        'slug' => 'previous-published-poem',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => $publishedAt,
    ]);
    $current = Post::create([
        'user_id' => $author->id,
        'title' => 'Current published poem',
        'slug' => 'current-published-poem',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => $publishedAt,
    ]);
    $next = Post::create([
        'user_id' => $author->id,
        'title' => 'Next published poem',
        'slug' => 'next-published-poem',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => $publishedAt,
    ]);
    Post::create([
        'user_id' => $author->id,
        'title' => 'Hidden draft neighbour',
        'slug' => 'hidden-draft-neighbour',
        'content' => 'Body',
        'status' => 'draft',
        'published_at' => $publishedAt,
    ]);
    Post::create([
        'user_id' => $author->id,
        'title' => 'Future scheduled neighbour',
        'slug' => 'future-scheduled-neighbour',
        'content' => 'Body',
        'status' => 'scheduled',
        'published_at' => now()->addDay(),
    ]);

    $this->get(route('post.show', $current))
        ->assertOk()
        ->assertSee('Share this post')
        ->assertSee('https://www.facebook.com/sharer/sharer.php?u=' . urlencode($current->public_url), false)
        ->assertSee('https://twitter.com/intent/tweet?url=' . urlencode($current->public_url), false)
        ->assertSee($previous->public_url)
        ->assertSee($next->public_url)
        ->assertSee('Previous published poem')
        ->assertSee('Next published poem')
        ->assertDontSee('Hidden draft neighbour')
        ->assertDontSee('Future scheduled neighbour');
});
