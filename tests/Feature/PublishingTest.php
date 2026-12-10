<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePost(array $attributes = []): Post
{
    return Post::create(array_merge([
        'user_id' => User::factory()->create()->id,
        'title' => 'Publishing test post',
        'slug' => 'publishing-test-post',
        'content' => '<p>Test content.</p>',
        'status' => 'draft',
    ], $attributes));
}

test('draft posts are not publicly accessible', function () {
    $post = makePost();

    $this->get(route('post.show', $post))->assertNotFound();
});

test('due scheduled posts are marked published and future posts remain scheduled', function () {
    $duePost = makePost([
        'slug' => 'scheduled-test-post',
        'status' => 'scheduled',
        'published_at' => now()->subMinute(),
    ]);

    $futurePost = makePost([
        'slug' => 'future-scheduled-test-post',
        'status' => 'scheduled',
        'published_at' => now()->addHour(),
    ]);

    $this->artisan('posts:publish-scheduled')
        ->expectsOutput('Published 1 scheduled post(s).')
        ->assertSuccessful();

    expect($duePost->fresh()->status)->toBe('published')
        ->and($futurePost->fresh()->status)->toBe('scheduled');

    $this->get(route('post.show', $duePost))
        ->assertOk()
        ->assertSee('Publishing test post');

    $this->get(route('post.show', $futurePost))->assertNotFound();
});
