<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\WordPressImport;
use App\Support\ReadingTime;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class ImportWordPress extends Command
{
    protected $signature = 'aatmabhivyakti:import-wordpress
        {--url=https://www.aatmabhivyakti.in : WordPress site root URL}
        {--per-page=100 : WordPress REST page size (1-100)}
        {--dry-run : Fetch and count records without writing anything}
        {--skip-media : Skip media metadata and file downloads}
        {--allow-external-media : Permit media downloads from a different hostname}
        {--insecure : Disable TLS verification for local migration environments only}';

    protected $description = 'Import Aatmabhivyakti content from the WordPress REST API';

    private string $sourceUrl;

    private string $sourceHash;

    private int $perPage;

    private array $stats = [];

    private array $mediaUrlMap = [];

    public function handle(): int
    {
        $this->sourceUrl = rtrim((string) $this->option('url'), '/');
        $this->sourceHash = sha1(Str::lower($this->sourceUrl));
        $this->perPage = max(1, min(100, (int) $this->option('per-page')));

        if (! filter_var($this->sourceUrl, FILTER_VALIDATE_URL)) {
            $this->error('The --url option must be a valid HTTP or HTTPS URL.');

            return self::FAILURE;
        }

        if ($this->option('insecure')) {
            $this->warn('TLS certificate verification is disabled for this import run.');
        }

        try {
            $payload = [
                'categories' => $this->fetchAll('categories'),
                'tags' => $this->fetchOptional('tags'),
                'users' => $this->fetchOptional('users'),
                'pages' => $this->fetchOptional('pages'),
                'posts' => $this->fetchAll('posts'),
                'comments' => $this->fetchOptional('comments', ['order' => 'asc', 'orderby' => 'id']),
                'media' => $this->option('skip-media') ? [] : $this->fetchOptional('media'),
            ];
        } catch (Throwable $exception) {
            $this->error('Unable to read the WordPress API: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->table(
                ['Resource', 'Available'],
                collect($payload)->map(fn (array $items, string $type) => [$type, count($items)])->values()->all()
            );
            $this->info('Dry run complete. No database records or files were changed.');

            return self::SUCCESS;
        }

        $this->withProgressBar($payload['categories'], fn (array $item) => $this->importCategory($item));
        $this->newLine();
        $this->withProgressBar($payload['tags'], fn (array $item) => $this->importTag($item));
        $this->newLine();
        $this->withProgressBar($payload['users'], fn (array $item) => $this->importUser($item));
        $this->newLine();
        $this->withProgressBar($payload['media'], fn (array $item) => $this->importMedia($item));
        $this->newLine();
        $this->withProgressBar($payload['pages'], fn (array $item) => $this->importPage($item));
        $this->newLine();
        $this->withProgressBar($payload['posts'], fn (array $item) => $this->importPost($item));
        $this->newLine();
        $this->withProgressBar($payload['comments'], fn (array $item) => $this->importComment($item));
        $this->newLine();

        $this->table(
            ['Resource', 'Imported/updated'],
            collect($this->stats)->map(fn (int $count, string $type) => [$type, $count])->values()->all()
        );
        $this->info('WordPress import completed. The command is safe to run again.');

        return self::SUCCESS;
    }

    private function fetchAll(string $resource, array $parameters = []): array
    {
        $items = [];
        $page = 1;
        $totalPages = 1;

        do {
            $response = $this->http()->get("{$this->sourceUrl}/wp-json/wp/v2/{$resource}", $parameters + [
                'per_page' => $this->perPage,
                'page' => $page,
                'context' => 'view',
            ])->throw();

            $data = $response->json();
            if (! is_array($data)) {
                throw new \RuntimeException("Unexpected response for {$resource}.");
            }

            array_push($items, ...$data);
            $totalPages = max(1, (int) ($response->header('X-WP-TotalPages') ?: 1));
            $page++;
        } while ($page <= $totalPages);

        return $items;
    }

    private function fetchOptional(string $resource, array $parameters = []): array
    {
        try {
            return $this->fetchAll($resource, $parameters);
        } catch (Throwable $exception) {
            $this->warn("Optional WordPress resource {$resource} is unavailable: {$exception->getMessage()}");

            return [];
        }
    }

    private function http(): PendingRequest
    {
        $request = Http::acceptJson()
            ->withUserAgent(config('publication.name').' WordPress Importer')
            ->retry(3, 500);

        return $this->option('insecure') ? $request->withoutVerifying() : $request;
    }

    private function importCategory(array $item): void
    {
        $category = $this->mapped('categories', $item['id'] ?? 0, Category::class)
            ?? Category::query()->firstOrNew(['slug' => $item['slug']]);
        $category->fill([
            'name' => $this->plain($item['name'] ?? ''),
            'slug' => $item['slug'],
            'description' => $this->plain($item['description'] ?? ''),
            'is_active' => true,
            'indexable' => true,
        ])->save();

        $this->remember('categories', $item['id'], $category);
    }

    private function importTag(array $item): void
    {
        $tag = $this->mapped('tags', $item['id'] ?? 0, Tag::class)
            ?? Tag::query()->firstOrNew(['slug' => $item['slug']]);
        $tag->fill(['name' => $this->plain($item['name'] ?? ''), 'slug' => $item['slug']])->save();

        $this->remember('tags', $item['id'], $tag);
    }

    private function importUser(array $item): void
    {
        $slug = $item['slug'] ?: 'wordpress-author-'.$item['id'];
        $user = $this->mapped('users', $item['id'] ?? 0, User::class)
            ?? User::query()->firstOrNew(['slug' => $slug]);

        $user->name = $this->plain($item['name'] ?? '') ?: 'Imported Author '.$item['id'];
        $user->slug = $slug;
        $user->bio = $this->plain($item['description'] ?? '');
        $user->role = 'author';
        if (! $user->exists) {
            $user->email = "wordpress-{$item['id']}@import.invalid";
            $user->password = Hash::make(Str::random(40));
        }
        $user->save();

        $this->remember('users', $item['id'], $user);
    }

    private function importMedia(array $item): void
    {
        $wordpressId = (int) ($item['id'] ?? 0);
        $source = (string) ($item['source_url'] ?? '');
        if (! $wordpressId || ! $source || ! $this->mediaHostAllowed($source)) {
            $this->stats['media skipped'] = ($this->stats['media skipped'] ?? 0) + 1;

            return;
        }

        $media = $this->mapped('media', $wordpressId, Media::class);
        $mimeType = Str::lower((string) ($item['mime_type'] ?? ''));
        $isConvertibleImage = in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true);
        $mediaDate = $this->date($item['date'] ?? $item['modified'] ?? null) ?? now();
        $sourceName = pathinfo((string) parse_url($source, PHP_URL_PATH), PATHINFO_FILENAME);
        $safeName = Str::slug($sourceName) ?: "media-{$wordpressId}";
        $extension = $isConvertibleImage ? 'webp' : $this->mediaExtension($mimeType, $source);
        $path = 'media/' . $mediaDate->format('Y/m') . "/{$wordpressId}-{$safeName}.{$extension}";

        if (! Storage::disk('public')->exists($path)) {
            try {
                $request = Http::withUserAgent(config('publication.name').' WordPress Importer')
                    ->retry(3, 500);
                if ($this->option('insecure')) {
                    $request = $request->withoutVerifying();
                }
                $response = $request
                    ->get($source)
                    ->throw();
                $contents = $isConvertibleImage
                    ? (string) (new ImageManager(new Driver))->read($response->body())->scaleDown(width: 1400)->toWebp(85)
                    : $response->body();
                Storage::disk('public')->put($path, $contents);
            } catch (Throwable $exception) {
                $this->warn("Media {$wordpressId} skipped: {$exception->getMessage()}");
                $this->stats['media skipped'] = ($this->stats['media skipped'] ?? 0) + 1;

                return;
            }
        }

        $media ??= new Media;
        if (! $media->exists) {
            $media->created_at = $mediaDate;
        }
        $media->fill([
            'user_id' => $this->mappedId('users', (int) ($item['author'] ?? 0), User::class),
            'file_name' => $safeName . '.' . $extension,
            'file_path' => $path,
            'mime_type' => $isConvertibleImage ? 'image/webp' : ($item['mime_type'] ?? null),
            'file_size' => Storage::disk('public')->size($path),
            'alt_text' => $this->plain($item['alt_text'] ?? ''),
            'caption' => $this->plain(data_get($item, 'caption.rendered', '')),
            'media_type' => Str::startsWith($mimeType, 'image/') ? 'image' : 'document',
        ])->save();

        $this->remember('media', $wordpressId, $media);
        $this->rememberMediaUrls($item, $media->url);
    }

    private function importPage(array $item): void
    {
        $page = $this->mapped('pages', $item['id'] ?? 0, Page::class)
            ?? Page::query()->firstOrNew(['slug' => $item['slug']]);
        $page->fill([
            'title' => $this->plain(data_get($item, 'title.rendered', '')),
            'slug' => $item['slug'],
            'excerpt' => $this->plain(data_get($item, 'excerpt.rendered', '')),
            'content' => data_get($item, 'content.rendered', ''),
            'is_published' => ($item['status'] ?? 'publish') === 'publish',
        ])->save();

        $this->remember('pages', $item['id'], $page);
    }

    private function importPost(array $item): void
    {
        $post = $this->mapped('posts', $item['id'] ?? 0, Post::class)
            ?? Post::query()->withTrashed()->where('slug', $item['slug'])->first()
            ?? new Post;
        $content = $this->localizeContentMedia((string) data_get($item, 'content.rendered', ''));
        $authorId = $this->mappedId('users', (int) ($item['author'] ?? 0), User::class)
            ?? $this->createPlaceholderAuthor((int) ($item['author'] ?? 0))->id;

        $post->fill([
            'user_id' => $authorId,
            'featured_media_id' => $this->mappedId('media', (int) ($item['featured_media'] ?? 0), Media::class),
            'title' => $this->plain(data_get($item, 'title.rendered', '')),
            'slug' => $item['slug'],
            'post_type' => 'creative-work',
            'excerpt' => Str::limit($this->plain(data_get($item, 'excerpt.rendered', '')), 255, ''),
            'content' => $content,
            'status' => ($item['status'] ?? 'publish') === 'publish' ? 'published' : 'draft',
            'published_at' => $this->date($item['date'] ?? null),
            'reading_time' => ReadingTime::calculate($content),
        ])->save();

        if ($post->trashed()) {
            $post->restore();
        }

        $post->categories()->sync(collect($item['categories'] ?? [])->map(
            fn ($id) => $this->mappedId('categories', (int) $id, Category::class)
        )->filter()->values()->all());
        $post->tags()->sync(collect($item['tags'] ?? [])->map(
            fn ($id) => $this->mappedId('tags', (int) $id, Tag::class)
        )->filter()->values()->all());

        $this->remember('posts', $item['id'], $post);
    }

    private function importComment(array $item): void
    {
        $postId = $this->mappedId('posts', (int) ($item['post'] ?? 0), Post::class);
        if (! $postId) {
            $this->stats['comments skipped'] = ($this->stats['comments skipped'] ?? 0) + 1;

            return;
        }

        $comment = $this->mapped('comments', $item['id'] ?? 0, Comment::class) ?? new Comment;
        $date = $this->date($item['date'] ?? null) ?? now();
        $comment->fill([
            'post_id' => $postId,
            'parent_id' => $this->mappedId('comments', (int) ($item['parent'] ?? 0), Comment::class),
            'author_name' => $this->plain($item['author_name'] ?? '') ?: 'Anonymous',
            'author_email' => Str::lower((string) ($item['author_email'] ?? '')),
            'author_url' => filled($item['author_url'] ?? null) ? $item['author_url'] : null,
            'content' => $this->plain(data_get($item, 'content.rendered', '')),
            'status' => 'approved',
            'approved_at' => $date,
        ]);
        $comment->created_at = $date;
        $comment->updated_at = $date;
        $comment->save();

        $this->remember('comments', $item['id'], $comment);
    }

    private function createPlaceholderAuthor(int $wordpressId): User
    {
        $existing = $this->mapped('users', $wordpressId, User::class);
        if ($existing) {
            return $existing;
        }

        $user = User::query()->firstOrCreate(
            ['email' => "wordpress-{$wordpressId}@import.invalid"],
            [
                'name' => "Imported Author {$wordpressId}",
                'slug' => "wordpress-author-{$wordpressId}",
                'password' => Hash::make(Str::random(40)),
                'role' => 'author',
            ]
        );
        $this->remember('users', $wordpressId, $user);

        return $user;
    }

    private function mapped(string $resource, int $wordpressId, string $modelClass): ?Model
    {
        if (! $wordpressId) {
            return null;
        }

        $mapping = WordPressImport::query()
            ->where('source_hash', $this->sourceHash)
            ->where('resource_type', $resource)
            ->where('wordpress_id', $wordpressId)
            ->first();

        return $mapping && $mapping->local_type === $modelClass
            ? $modelClass::query()->find($mapping->local_id)
            : null;
    }

    private function mappedId(string $resource, int $wordpressId, string $modelClass): ?int
    {
        return $this->mapped($resource, $wordpressId, $modelClass)?->getKey();
    }

    private function remember(string $resource, int $wordpressId, Model $model): void
    {
        WordPressImport::query()->updateOrCreate(
            [
                'source_hash' => $this->sourceHash,
                'resource_type' => $resource,
                'wordpress_id' => $wordpressId,
            ],
            [
                'source_url' => $this->sourceUrl,
                'local_type' => $model::class,
                'local_id' => $model->getKey(),
                'imported_at' => now(),
            ]
        );

        $this->stats[$resource] = ($this->stats[$resource] ?? 0) + 1;
    }

    private function plain(?string $value): string
    {
        return trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function date(?string $value): ?Carbon
    {
        return filled($value) ? Carbon::parse($value) : null;
    }

    private function mediaHostAllowed(string $url): bool
    {
        if ($this->option('allow-external-media')) {
            return true;
        }

        return Str::lower((string) parse_url($url, PHP_URL_HOST))
            === Str::lower((string) parse_url($this->sourceUrl, PHP_URL_HOST));
    }

    private function mediaExtension(string $mimeType, string $url): string
    {
        return match (Str::lower($mimeType)) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => Str::lower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'bin',
        };
    }

    private function rememberMediaUrls(array $item, string $localUrl): void
    {
        $urls = collect([(string) ($item['source_url'] ?? '')])
            ->merge(collect(data_get($item, 'media_details.sizes', []))->pluck('source_url'))
            ->filter(fn ($url) => is_string($url) && $url !== '');

        foreach ($urls as $url) {
            $this->mediaUrlMap[$url] = $localUrl;
        }
    }

    private function localizeContentMedia(string $content): string
    {
        if ($content === '' || $this->mediaUrlMap === []) {
            return $content;
        }

        // Replace longer resized URLs first, then remove stale responsive
        // attributes which can otherwise continue loading from WordPress.
        uksort($this->mediaUrlMap, fn (string $left, string $right) => strlen($right) <=> strlen($left));
        $content = str_replace(array_keys($this->mediaUrlMap), array_values($this->mediaUrlMap), $content);

        return (string) preg_replace('/\s+(?:srcset|sizes)=(?:"[^"]*"|\'[^\']*\')/i', '', $content);
    }
}
