<?php

use App\Models\Advertisement;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->media = Media::create([
        'file_name' => 'banner.webp',
        'file_path' => 'media/banner.webp',
        'mime_type' => 'image/webp',
        'media_type' => 'image',
        'alt_text' => 'Default banner',
    ]);
});

test('only active advertisements within their schedule are rendered', function () {
    Advertisement::create([
        'media_id' => $this->media->id,
        'name' => 'Visible campaign',
        'placement' => 'header_banner',
        'destination_url' => 'https://advertiser.example/campaign',
        'alt_text' => 'Visible campaign banner',
        'is_active' => true,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDay(),
    ]);
    Advertisement::create([
        'media_id' => $this->media->id,
        'name' => 'Expired campaign',
        'placement' => 'header_banner',
        'alt_text' => 'Expired campaign banner',
        'is_active' => true,
        'ends_at' => now()->subMinute(),
    ]);
    Advertisement::create([
        'media_id' => $this->media->id,
        'name' => 'Disabled campaign',
        'placement' => 'header_banner',
        'alt_text' => 'Disabled campaign banner',
        'is_active' => false,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Visible campaign banner')
        ->assertSee('https://advertiser.example/campaign')
        ->assertSee('rel="sponsored noopener noreferrer"', false)
        ->assertSee('max-h-48 sm:max-h-56', false)
        ->assertDontSee('Expired campaign banner')
        ->assertDontSee('Disabled campaign banner');
});

test('post advertisements render only in their configured placement', function () {
    $author = User::factory()->create();
    $post = Post::create([
        'user_id' => $author->id,
        'title' => 'Post with promotion',
        'slug' => 'post-with-promotion',
        'content' => '<p>Body</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
    Advertisement::create([
        'media_id' => $this->media->id,
        'name' => 'Article campaign',
        'placement' => 'post_after_content',
        'alt_text' => 'Article campaign banner',
        'is_active' => true,
    ]);

    $this->get(route('post.show', $post))
        ->assertOk()
        ->assertSee('Article campaign banner')
        ->assertSee('max-h-64 sm:max-h-72', false);

    $this->get('/')->assertDontSee('Article campaign banner');
});

test('footer banners are centered and constrained without changing other placements', function () {
    Advertisement::create([
        'media_id' => $this->media->id,
        'name' => 'Footer campaign',
        'placement' => 'footer_banner',
        'is_active' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('w-fit max-w-full mx-auto', false)
        ->assertSee('max-h-72 sm:max-h-80', false);
});

test('editors can manage advertisements while only admins can delete them', function () {
    $editor = User::factory()->create(['role' => 'editor']);
    $admin = User::factory()->create(['role' => 'admin']);
    $advertisement = Advertisement::create([
        'media_id' => $this->media->id,
        'name' => 'Managed campaign',
        'placement' => 'footer_banner',
    ]);

    expect($editor->can('update', $advertisement))->toBeTrue()
        ->and($editor->can('delete', $advertisement))->toBeFalse()
        ->and($admin->can('delete', $advertisement))->toBeTrue();
});
