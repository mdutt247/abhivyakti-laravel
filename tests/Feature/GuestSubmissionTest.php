<?php

use App\Filament\Resources\GuestSubmissions\GuestSubmissionResource;
use App\Models\Category;
use App\Models\GuestSubmission;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function submissionPayload(array $overrides = []): array
{
    return array_merge([
        'author_name' => 'Guest Writer',
        'author_email' => 'guest@example.test',
        'author_bio' => 'A new literary voice.',
        'title' => 'A submitted poem',
        'post_type' => 'creative-work',
        'excerpt' => 'A short introduction.',
        'content' => str_repeat('This is an original literary submission. ', 4),
        'terms' => '1',
        'website' => '',
    ], $overrides);
}

test('guest submission form requires no account', function () {
    config(['services.turnstile.enabled' => false]);

    $this->get(route('submissions.create'))
        ->assertOk()
        ->assertSee('name="website"', false)
        ->assertSee('name="post_type" required data-custom-select', false)
        ->assertSee('name="category_id" data-custom-select', false)
        ->assertSee('name="content"', false);
});

test('honeypot rejects automated submissions', function () {
    config(['services.turnstile.enabled' => false]);

    $this->withSession(['guest_submission_started_at' => now()->subSeconds(5)->timestamp])
        ->post(route('submissions.store'), submissionPayload(['website' => 'https://spam.example']))
        ->assertSessionHasErrors('website');

    expect(GuestSubmission::count())->toBe(0);
});

test('turnstile is verified server side before storing a pending submission', function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret_key' => 'secret-key',
    ]);
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
    ]);

    $category = Category::create(['name' => 'Poetry', 'slug' => 'poetry', 'is_active' => true]);

    $this->withSession(['guest_submission_started_at' => now()->subSeconds(5)->timestamp])
        ->post(route('submissions.store'), submissionPayload([
            'category_id' => $category->id,
            'cf-turnstile-response' => 'verified-token',
        ]))
        ->assertRedirect(route('submissions.create'))
        ->assertSessionHas('submission_success');

    $submission = GuestSubmission::firstOrFail();

    expect($submission->status)->toBe('pending')
        ->and($submission->author_email)->toBe('guest@example.test')
        ->and($submission->category_id)->toBe($category->id);

    Http::assertSent(fn ($request): bool => $request['secret'] === 'secret-key'
        && $request['response'] === 'verified-token'
        && filled($request['idempotency_key']));
});

test('failed turnstile validation does not store the submission', function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret_key' => 'secret-key',
    ]);
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false]),
    ]);

    $this->withSession(['guest_submission_started_at' => now()->subSeconds(5)->timestamp])
        ->post(route('submissions.store'), submissionPayload(['cf-turnstile-response' => 'bad-token']))
        ->assertSessionHasErrors('cf-turnstile-response');

    expect(GuestSubmission::count())->toBe(0);
});

test('editorial approval creates an author profile and a private draft post', function () {
    $editor = User::factory()->create(['role' => 'editor']);
    $category = Category::create(['name' => 'Poetry', 'slug' => 'poetry', 'is_active' => true]);
    $submission = GuestSubmission::create(submissionPayload([
        'category_id' => $category->id,
        'terms' => null,
        'website' => null,
    ]));

    $post = $submission->createDraft($editor->id);

    expect($post->status)->toBe('draft')
        ->and($post->user->email)->toBe('guest@example.test')
        ->and($post->categories->modelKeys())->toBe([$category->id])
        ->and($submission->fresh()->status)->toBe('approved')
        ->and($submission->fresh()->post_id)->toBe($post->id)
        ->and(Post::published()->whereKey($post)->exists())->toBeFalse();
});

test('authors cannot review guest submissions', function () {
    $author = User::factory()->create(['role' => 'author']);

    expect($author->can('viewAny', GuestSubmission::class))->toBeFalse();

    $this->actingAs($author)->get(GuestSubmissionResource::getUrl())->assertForbidden();
});

test('editors can open the guest submission moderation screen', function () {
    $editor = User::factory()->create(['role' => 'editor']);

    $this->actingAs($editor)->get(GuestSubmissionResource::getUrl())->assertOk();
});
