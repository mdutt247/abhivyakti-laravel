<?php

use App\Models\Post;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('launch check fails when required publication content is absent', function () {
    $this->artisan('aatmabhivyakti:launch-check', ['--skip-storage' => true])
        ->expectsOutputToContain('Launch checks did not pass')
        ->assertFailed();
});

test('launch check passes required checks with seeded published content', function () {
    config([
        'services.turnstile.site_key' => 'production-site-key',
        'services.turnstile.secret_key' => 'production-secret-key',
    ]);
    $this->seed(MenuItemSeeder::class);
    $author = User::factory()->create();
    Post::create([
        'user_id' => $author->id,
        'title' => 'Launch-ready post',
        'slug' => 'launch-ready-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->artisan('aatmabhivyakti:launch-check', ['--skip-storage' => true])
        ->expectsOutputToContain('All required launch checks passed')
        ->assertSuccessful();
});

test('launch check can require observed wordpress import counts', function () {
    $this->seed(MenuItemSeeder::class);
    $author = User::factory()->create();
    Post::create([
        'user_id' => $author->id,
        'title' => 'Locally published post',
        'slug' => 'locally-published-post',
        'content' => 'Body',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->artisan('aatmabhivyakti:launch-check', [
        '--skip-storage' => true,
        '--require-import-counts' => true,
    ])->expectsOutputToContain('Launch checks did not pass')->assertFailed();
});
