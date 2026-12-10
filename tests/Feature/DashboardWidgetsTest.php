<?php

use App\Filament\Widgets\CategoryPerformance;
use App\Filament\Widgets\EditorialOverview;
use App\Filament\Widgets\PublishingTrendChart;
use App\Filament\Widgets\TopPosts;
use App\Models\Category;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('dashboard report widgets render for administrators', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
    $category = Category::create(['name' => 'Economy', 'slug' => 'economy']);
    $post = Post::create([
        'user_id' => $admin->id,
        'title' => 'Economic outlook',
        'slug' => 'economic-outlook',
        'content' => 'Report',
        'status' => 'published',
        'published_at' => now(),
        'views' => 250,
    ]);
    $post->categories()->attach($category);
    Subscriber::create(['email' => 'reader@example.com', 'is_active' => true, 'subscribed_at' => now()]);

    $this->actingAs($admin);

    Livewire::test(EditorialOverview::class)->assertSuccessful()->assertSee('Published posts')->assertSee('Active subscribers');
    Livewire::test(PublishingTrendChart::class)->assertSuccessful();
    Livewire::test(TopPosts::class)->assertSuccessful()->assertSee('Economic outlook');
    Livewire::test(CategoryPerformance::class)->assertSuccessful()->assertSee('Economy');
});

test('author dashboard hides subscriber metrics and other authors posts', function () {
    $author = User::factory()->create(['role' => 'author']);
    $other = User::factory()->create(['role' => 'author']);
    Post::create(['user_id' => $author->id, 'title' => 'Owned report', 'slug' => 'owned-report', 'content' => 'Owned', 'status' => 'published', 'published_at' => now(), 'views' => 10]);
    Post::create(['user_id' => $other->id, 'title' => 'Other report', 'slug' => 'other-report', 'content' => 'Other', 'status' => 'published', 'published_at' => now(), 'views' => 500]);

    $this->actingAs($author);

    Livewire::test(EditorialOverview::class)->assertSuccessful()->assertDontSee('Active subscribers');
    Livewire::test(TopPosts::class)->assertSuccessful()->assertSee('Owned report')->assertDontSee('Other report');
});
