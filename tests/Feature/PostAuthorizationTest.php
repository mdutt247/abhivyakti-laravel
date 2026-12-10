<?php

use App\Models\Post;
use App\Models\User;
use App\Support\EditorialPromotion;

test('authors cannot curate featured posts or top picks', function () {
    $author = User::factory()->make(['role' => 'author']);

    $data = EditorialPromotion::protect([
        'is_featured' => true,
        'is_top_pick' => true,
        'sort_order' => -100,
    ], $author);

    expect($data['is_featured'])->toBeFalse()
        ->and($data['is_top_pick'])->toBeFalse()
        ->and($data['sort_order'])->toBe(0);
});

test('authors cannot change existing editorial promotion settings', function () {
    $author = User::factory()->make(['role' => 'author']);
    $post = new Post([
        'is_featured' => true,
        'is_top_pick' => false,
        'sort_order' => 12,
    ]);

    $data = EditorialPromotion::protect([
        'is_featured' => false,
        'is_top_pick' => true,
        'sort_order' => 1,
    ], $author, $post);

    expect($data['is_featured'])->toBeTrue()
        ->and($data['is_top_pick'])->toBeFalse()
        ->and($data['sort_order'])->toBe(12);
});

test('admins and editors can curate featured posts and top picks', function (string $role) {
    $user = User::factory()->make(['role' => $role]);
    $requested = [
        'is_featured' => true,
        'is_top_pick' => true,
        'sort_order' => 3,
    ];

    expect(EditorialPromotion::protect($requested, $user))->toBe($requested);
})->with(['admin', 'editor']);
