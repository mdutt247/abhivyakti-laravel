<?php

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('post tags link to their published-only archive', function () {
    $author = User::factory()->create();
    $tag = Tag::create(['name' => 'Public Finance', 'slug' => 'public-finance']);

    $published = Post::create([
        'user_id' => $author->id,
        'title' => 'Published tagged post',
        'slug' => 'published-tagged-post',
        'content' => '<p>Published.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $draft = Post::create([
        'user_id' => $author->id,
        'title' => 'Draft tagged post',
        'slug' => 'draft-tagged-post',
        'content' => '<p>Draft.</p>',
        'status' => 'draft',
    ]);

    $tag->posts()->attach([$published->id, $draft->id]);

    $this->get(route('post.show', $published))
        ->assertOk()
        ->assertSee(route('tag.show', $tag))
        ->assertSee('#Public Finance');

    $this->get(route('tag.show', $tag))
        ->assertOk()
        ->assertSee($published->title)
        ->assertDontSee($draft->title);
});

test('unknown tag slugs return not found', function () {
    $this->get('/tag/not-a-real-tag')->assertNotFound();
});
