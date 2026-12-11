<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.turnstile.enabled' => false]);

    $this->author = User::factory()->create();
    $this->post = Post::create([
        'user_id' => $this->author->id,
        'title' => 'Commented poem',
        'slug' => 'commented-poem',
        'content' => '<p>Poem body.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
});

test('guest comments are stored as pending and email stays private', function () {
    $this->post(route('comments.store', $this->post), [
        'author_name' => 'Reader One',
        'author_email' => 'READER@example.com',
        'author_url' => 'https://example.com',
        'content' => 'A thoughtful response.',
    ])->assertRedirect()->assertSessionHas('comment_success');

    $comment = Comment::firstOrFail();

    expect($comment->status)->toBe('pending')
        ->and($comment->author_email)->toBe('reader@example.com');

    $this->get(route('post.show', $this->post))
        ->assertOk()
        ->assertDontSee('A thoughtful response.')
        ->assertDontSee('reader@example.com');
});

test('only approved comments and replies are displayed', function () {
    $approved = Comment::create([
        'post_id' => $this->post->id,
        'author_name' => 'Visible Reader',
        'author_email' => 'visible@example.com',
        'content' => 'Visible response',
        'status' => 'approved',
    ]);
    Comment::create([
        'post_id' => $this->post->id,
        'parent_id' => $approved->id,
        'author_name' => 'Reply Reader',
        'author_email' => 'reply@example.com',
        'content' => 'Visible reply',
        'status' => 'approved',
    ]);
    Comment::create([
        'post_id' => $this->post->id,
        'author_name' => 'Pending Reader',
        'author_email' => 'pending@example.com',
        'content' => 'Hidden pending response',
        'status' => 'pending',
    ]);

    $this->get(route('post.show', $this->post))
        ->assertOk()
        ->assertSee('Visible response')
        ->assertSee('Visible reply')
        ->assertDontSee('Hidden pending response');
});

test('honeypot submissions are acknowledged without being stored', function () {
    $this->post(route('comments.store', $this->post), [
        'author_name' => 'Bot',
        'author_email' => 'bot@example.com',
        'content' => 'Automated content',
        'company' => 'Spam Company',
    ])->assertRedirect()->assertSessionHas('comment_success');

    expect(Comment::count())->toBe(0);
});

test('replies must target an approved comment on the same post', function () {
    $otherPost = Post::create([
        'user_id' => $this->author->id,
        'title' => 'Other post',
        'slug' => 'other-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $otherComment = Comment::create([
        'post_id' => $otherPost->id,
        'author_name' => 'Other Reader',
        'author_email' => 'other@example.com',
        'content' => 'Other response',
        'status' => 'approved',
    ]);

    $this->post(route('comments.store', $this->post), [
        'author_name' => 'Reader',
        'author_email' => 'reader@example.com',
        'content' => 'Invalid reply',
        'parent_id' => $otherComment->id,
    ])->assertNotFound();

    expect(Comment::count())->toBe(1);
});

test('moderators can approve comments and approved comments appear on the homepage', function () {
    $editor = User::factory()->create(['role' => 'editor']);
    $comment = Comment::create([
        'post_id' => $this->post->id,
        'author_name' => 'Homepage Reader',
        'author_email' => 'home@example.com',
        'content' => 'A recent approved response',
        'status' => 'pending',
    ]);

    expect($editor->can('update', $comment))->toBeTrue();

    $this->actingAs($editor);
    $comment->update(['status' => 'approved']);

    expect($comment->fresh()->approved_at)->not->toBeNull()
        ->and($comment->fresh()->moderated_by)->toBe($editor->id);

    $this->get('/')
        ->assertOk()
        ->assertSee('Recent Comments')
        ->assertSee('A recent approved response');
});
