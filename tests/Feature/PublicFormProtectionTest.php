<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret_key' => 'secret-key',
    ]);

    $author = User::factory()->create();
    $this->post = Post::create([
        'user_id' => $author->id,
        'title' => 'Protected public forms',
        'slug' => 'protected-public-forms',
        'content' => '<p>Published work.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
});

test('turnstile component renders when no shared errors variable exists', function () {
    $html = Blade::render('<x-turnstile />');

    expect($html)
        ->toContain('class="cf-turnstile"')
        ->toContain('data-response-field-name="cf-turnstile-response"');
});

test('comment and newsletter forms render distinct turnstile fields and honeypots', function () {
    $response = $this->get(route('post.show', $this->post))->assertOk();

    $response
        ->assertSee('name="company"', false)
        ->assertSee('data-response-field-name="comment_turnstile_response"', false)
        ->assertSee('name="newsletter_website"', false)
        ->assertSee('data-response-field-name="newsletter_turnstile_response"', false);

    expect(substr_count($response->getContent(), 'https://challenges.cloudflare.com/turnstile/v0/api.js'))->toBe(1);
});

test('comment honeypot is silently acknowledged without turnstile or persistence', function () {
    Http::fake();

    $this->post(route('comments.store', $this->post), [
        'author_name' => 'Bot',
        'author_email' => 'bot@example.test',
        'content' => 'Automated response.',
        'company' => 'Spam Company',
    ])->assertRedirect()->assertSessionHas('comment_success');

    expect(Comment::count())->toBe(0);
    Http::assertNothingSent();
});

test('comments require successful server-side turnstile verification', function () {
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false]),
    ]);

    $this->post(route('comments.store', $this->post), [
        'author_name' => 'Reader',
        'author_email' => 'reader@example.test',
        'content' => 'A genuine response.',
        'comment_turnstile_response' => 'invalid-token',
    ])->assertSessionHasErrors('comment_turnstile_response');

    expect(Comment::count())->toBe(0);
});

test('verified comments are stored for moderation', function () {
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
    ]);

    $this->post(route('comments.store', $this->post), [
        'author_name' => 'Reader',
        'author_email' => 'reader@example.test',
        'content' => 'A verified response.',
        'comment_turnstile_response' => 'verified-token',
    ])->assertRedirect()->assertSessionHas('comment_success');

    expect(Comment::count())->toBe(1);
    Http::assertSent(fn ($request): bool => $request['response'] === 'verified-token');
});

test('newsletter honeypot is silently acknowledged without turnstile or persistence', function () {
    Http::fake();

    $this->post(route('newsletter.store'), [
        'email' => 'bot@example.test',
        'newsletter_website' => 'https://spam.example',
    ])->assertRedirect()->assertSessionHas('newsletter_success');

    expect(Subscriber::count())->toBe(0);
    Http::assertNothingSent();
});

test('newsletter subscriptions require successful server-side turnstile verification', function () {
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false]),
    ]);

    $this->post(route('newsletter.store'), [
        'email' => 'reader@example.test',
        'newsletter_turnstile_response' => 'invalid-token',
    ])->assertSessionHasErrors('newsletter_turnstile_response');

    expect(Subscriber::count())->toBe(0);
});

test('verified newsletter subscriptions are stored', function () {
    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
    ]);

    $this->post(route('newsletter.store'), [
        'email' => 'reader@example.test',
        'newsletter_turnstile_response' => 'verified-token',
    ])->assertRedirect()->assertSessionHas('newsletter_success');

    expect(Subscriber::query()->where('email', 'reader@example.test')->exists())->toBeTrue();
});
