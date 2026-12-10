<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('legacy wordpress search requests redirect to the application search', function () {
    $this->get('/?s=%E0%A4%95%E0%A4%B5%E0%A4%BF%E0%A4%A4%E0%A4%BE')
        ->assertStatus(301)
        ->assertRedirect(route('search', ['q' => 'कविता']));
});

test('legacy archive pagination redirects while preserving the page number', function () {
    $category = Category::create(['name' => 'Kavita / Shayari', 'slug' => 'kavita-shayari']);
    $author = User::factory()->create(['slug' => 'archive-author']);

    $this->get('/page/2')
        ->assertStatus(301)
        ->assertRedirect(route('home', ['page' => 2]));

    $this->get('/kavita-shayari/page/3')
        ->assertStatus(301)
        ->assertRedirect(route('legacy.category', [$category, 'page' => 3]));

    $this->get('/author/archive-author/page/4')
        ->assertStatus(301)
        ->assertRedirect(route('author.show', [$author, 'page' => 4]));
});

test('legacy wordpress feeds redirect to the canonical rss feed', function () {
    $this->get('/feed')->assertStatus(301)->assertRedirect(route('feed'));
    $this->get('/comments/feed')->assertStatus(301)->assertRedirect(route('feed'));
});
