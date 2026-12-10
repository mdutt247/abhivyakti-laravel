<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\WordPressImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function fakeWordPressApi(bool $withMedia = false): void
{
    $headers = ['X-WP-TotalPages' => '1'];

    $responses = [
        '*/wp-json/wp/v2/categories*' => Http::response([[
            'id' => 7,
            'name' => 'Kavita / Shayari',
            'slug' => 'kavita-shayari',
            'description' => 'Poetry',
        ]], 200, $headers),
        '*/wp-json/wp/v2/tags*' => Http::response([[
            'id' => 8,
            'name' => 'जीवन',
            'slug' => 'jeevan',
        ]], 200, $headers),
        '*/wp-json/wp/v2/users*' => Http::response([[
            'id' => 3,
            'name' => 'Sunil Chauhan',
            'slug' => 'sunil-chauhan',
            'description' => 'Poet',
        ]], 200, $headers),
        '*/wp-json/wp/v2/pages*' => Http::response([[
            'id' => 20,
            'slug' => 'disclaimer',
            'status' => 'publish',
            'title' => ['rendered' => 'Disclaimer'],
            'excerpt' => ['rendered' => '<p>Legal information</p>'],
            'content' => ['rendered' => '<p>Imported disclaimer.</p>'],
        ]], 200, $headers),
        '*/wp-json/wp/v2/posts*' => Http::response([[
            'id' => 101,
            'author' => 3,
            'featured_media' => $withMedia ? 77 : 0,
            'categories' => [7],
            'tags' => [8],
            'slug' => 'safar',
            'status' => 'publish',
            'date' => '2025-06-05T08:00:00',
            'title' => ['rendered' => 'सफर'],
            'excerpt' => ['rendered' => '<p>जीवन का सफर</p>'],
            'content' => ['rendered' => $withMedia
                ? '<p>Imported poem body.</p><img src="https://legacy.example.test/wp-content/uploads/flower-300x200.png" srcset="https://legacy.example.test/wp-content/uploads/flower-300x200.png 300w, https://legacy.example.test/wp-content/uploads/flower.png 1200w" sizes="(max-width: 300px) 100vw, 300px">'
                : '<p>Imported poem body.</p>'],
        ]], 200, $headers),
        '*/wp-json/wp/v2/comments*' => Http::response([[
            'id' => 501,
            'post' => 101,
            'parent' => 0,
            'author_name' => 'Reader',
            'author_email' => '',
            'author_url' => '',
            'date' => '2025-06-06T09:30:00',
            'content' => ['rendered' => '<p>सुंदर रचना</p>'],
        ]], 200, $headers),
    ];

    if ($withMedia) {
        $responses['*/wp-json/wp/v2/media*'] = Http::response([[
            'id' => 77,
            'author' => 3,
            'date' => '2025-06-01T08:00:00',
            'source_url' => 'https://legacy.example.test/wp-content/uploads/flower.png',
            'mime_type' => 'image/png',
            'alt_text' => 'Flower',
            'caption' => ['rendered' => '<p>A flower</p>'],
            'media_details' => ['sizes' => [
                'medium' => ['source_url' => 'https://legacy.example.test/wp-content/uploads/flower-300x200.png'],
            ]],
        ]], 200, $headers);
        $responses['https://legacy.example.test/wp-content/uploads/flower.png'] = Http::response(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
            200,
            ['Content-Type' => 'image/png']
        );
    }

    Http::fake($responses);
}

test('wordpress importer creates publication content and can be rerun safely', function () {
    fakeWordPressApi();

    $this->artisan('aatmabhivyakti:import-wordpress', [
        '--url' => 'https://legacy.example.test',
        '--skip-media' => true,
    ])->assertSuccessful();

    $post = Post::where('slug', 'safar')->firstOrFail();

    expect(Category::where('slug', 'kavita-shayari')->count())->toBe(1)
        ->and(Tag::where('slug', 'jeevan')->count())->toBe(1)
        ->and(User::where('slug', 'sunil-chauhan')->count())->toBe(1)
        ->and(Page::where('slug', 'disclaimer')->value('content'))->toContain('Imported disclaimer')
        ->and($post->title)->toBe('सफर')
        ->and($post->categories()->first()->slug)->toBe('kavita-shayari')
        ->and($post->tags()->first()->slug)->toBe('jeevan')
        ->and(Comment::where('post_id', $post->id)->value('status'))->toBe('approved')
        ->and(WordPressImport::count())->toBe(6);

    fakeWordPressApi();
    $this->artisan('aatmabhivyakti:import-wordpress', [
        '--url' => 'https://legacy.example.test',
        '--skip-media' => true,
    ])->assertSuccessful();

    expect(Post::count())->toBe(1)
        ->and(Comment::count())->toBe(1)
        ->and(WordPressImport::count())->toBe(6);
});

test('wordpress importer dry run does not change the database', function () {
    fakeWordPressApi();

    $this->artisan('aatmabhivyakti:import-wordpress', [
        '--url' => 'https://legacy.example.test',
        '--skip-media' => true,
        '--dry-run' => true,
    ])->assertSuccessful();

    expect(Post::count())->toBe(0)
        ->and(Category::count())->toBe(0)
        ->and(WordPressImport::count())->toBe(0);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/wp-json/wp/v2/posts'));
});

test('wordpress importer downloads and assigns featured media', function () {
    Storage::fake('public');
    fakeWordPressApi(withMedia: true);

    $this->artisan('aatmabhivyakti:import-wordpress', [
        '--url' => 'https://legacy.example.test',
    ])->assertSuccessful();

    $media = Media::firstOrFail();

    expect($media->alt_text)->toBe('Flower')
        ->and(Post::where('slug', 'safar')->value('featured_media_id'))->toBe($media->id)
        ->and($media->file_path)->toBe('media/2025/06/77-flower.webp')
        ->and($media->mime_type)->toBe('image/webp')
        ->and(Post::where('slug', 'safar')->value('content'))->toContain('/storage/media/2025/06/77-flower.webp')
        ->and(Post::where('slug', 'safar')->value('content'))->not->toContain('legacy.example.test/wp-content/uploads')
        ->and(Post::where('slug', 'safar')->value('content'))->not->toContain('srcset=')
        ->and(Post::where('slug', 'safar')->value('content'))->not->toContain('sizes=');
    Storage::disk('public')->assertExists('media/2025/06/77-flower.webp');
});
