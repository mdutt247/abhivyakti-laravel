<?php

use App\Models\MenuItem;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('active menu items render in their frontend location', function () {
    MenuItem::create([
        'label' => 'About',
        'location' => 'header',
        'link_type' => 'custom',
        'url' => '/about',
        'target' => '_self',
        'is_active' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('href="/about"', escape: false)
        ->assertSee('About');
});

test('post type menu items link to filtered post archives', function () {
    $author = User::factory()->create();

    $analysis = Post::create([
        'user_id' => $author->id,
        'title' => 'Analysis post',
        'slug' => 'analysis-post',
        'post_type' => 'analysis',
        'content' => '<p>Analysis.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    Post::create([
        'user_id' => $author->id,
        'title' => 'Article post',
        'slug' => 'article-post',
        'post_type' => 'article',
        'content' => '<p>Article.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    MenuItem::create([
        'label' => 'Analysis',
        'location' => 'header',
        'link_type' => 'post_type',
        'post_type' => 'analysis',
        'target' => '_self',
        'is_active' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee(route('post-type.show', 'analysis'));

    $this->get(route('post-type.show', 'analysis'))
        ->assertOk()
        ->assertSee($analysis->title)
        ->assertDontSee('Article post');
});

test('authors menu displays authors with published work only', function () {
    $publishedAuthor = User::factory()->create(['name' => 'Navigation Author']);
    $draftAuthor = User::factory()->create(['name' => 'Hidden Navigation Author']);

    Post::create([
        'user_id' => $publishedAuthor->id,
        'title' => 'Published navigation post',
        'slug' => 'published-navigation-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);
    Post::create([
        'user_id' => $draftAuthor->id,
        'title' => 'Draft navigation post',
        'slug' => 'draft-navigation-post',
        'content' => 'Body',
        'status' => 'draft',
    ]);

    $menu = MenuItem::create([
        'label' => 'Authors',
        'location' => 'primary',
        'link_type' => 'authors',
        'target' => '_self',
        'is_active' => true,
    ]);

    expect($menu->resolved_url)->toBe(route('author.index'));

    $this->get('/')
        ->assertOk()
        ->assertSee(route('author.index'))
        ->assertSee(route('author.show', $publishedAuthor))
        ->assertSee('Navigation Author')
        ->assertSee('View all authors')
        ->assertDontSee('Hidden Navigation Author');
});
