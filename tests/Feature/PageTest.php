<?php

use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('published pages render and unpublished pages return not found', function () {
    $published = Page::create(['title' => 'About', 'slug' => 'about', 'content' => '<p>About content</p>', 'is_published' => true]);
    $draft = Page::create(['title' => 'Draft', 'slug' => 'draft', 'content' => '<p>Draft content</p>', 'is_published' => false]);

    $this->get(route('page.show', $published))->assertOk()->assertSee('About content');
    $this->get(route('page.show', $draft))->assertNotFound();
});

test('required footer pages are seeded and linked', function () {
    $this->seed(PageSeeder::class);

    expect(Page::count())->toBe(5)
        ->and(MenuItem::where('location', 'footer_about')->where('is_active', true)->count())->toBe(2)
        ->and(MenuItem::where('location', 'footer_legal')->where('is_active', true)->count())->toBe(2);

    $this->get('/')->assertOk()
        ->assertSee('About Us')
        ->assertSee('Use of Cookies')
        ->assertSee(route('page.show', Page::where('slug', 'contact')->firstOrFail()));
});
