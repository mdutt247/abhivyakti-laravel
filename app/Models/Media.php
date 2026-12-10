<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected ?Collection $resolvedAttachmentReferences = null;

    protected $table = 'media';

    protected $fillable = [
        'user_id',
        'file_name',
        'file_path',
        'thumbnail_path',
        'mime_type',
        'file_size',
        'alt_text',
        'caption',
        'media_type',
    ];

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    public function getUrlAttribute()
    {
        return Storage::disk('public')->url($this->file_path);
    }

    public function getThumbnailUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->thumbnail_path ?: $this->file_path);
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTS
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::deleting(function ($media) {

            if ($media->file_path && Storage::disk('public')->exists($media->file_path)) {

                Storage::disk('public')->delete($media->file_path);
            }

            if ($media->thumbnail_path && Storage::disk('public')->exists($media->thumbnail_path)) {
                Storage::disk('public')->delete($media->thumbnail_path);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'featured_media_id')->withTrashed();
    }

    public function advertisements()
    {
        return $this->hasMany(Advertisement::class);
    }

    public function attachmentReferences(): Collection
    {
        if ($this->resolvedAttachmentReferences instanceof Collection) {
            return $this->resolvedAttachmentReferences;
        }

        $references = collect();

        $posts = $this->relationLoaded('posts')
            ? $this->posts
            : $this->posts()->get(['id', 'title', 'content']);

        $posts
            ->each(function (Post $post) use ($references): void {
                $contexts = ['Featured image'];

                if ($this->contentReferencesMedia($post->content)) {
                    $contexts[] = 'Content';
                }

                $references->push($this->reference('Post', $post->id, $post->title, $contexts));
            });

        Post::query()
            ->withTrashed()
            ->where(fn ($query) => $query
                ->whereNull('featured_media_id')
                ->orWhere('featured_media_id', '!=', $this->getKey()))
            ->where(fn ($query) => $this->applyContentCandidateScope($query))
            ->get(['id', 'title', 'content'])
            ->filter(fn (Post $post): bool => $this->contentReferencesMedia($post->content))
            ->each(fn (Post $post) => $references->push(
                $this->reference('Post', $post->id, $post->title, ['Content'])
            ));

        Page::query()
            ->where(fn ($query) => $this->applyContentCandidateScope($query))
            ->get(['id', 'title', 'content'])
            ->filter(fn (Page $page): bool => $this->contentReferencesMedia($page->content))
            ->each(fn (Page $page) => $references->push(
                $this->reference('Page', $page->id, $page->title, ['Content'])
            ));

        $advertisements = $this->relationLoaded('advertisements')
            ? $this->advertisements
            : $this->advertisements()->get(['id', 'name', 'placement']);

        $advertisements
            ->each(fn (Advertisement $advertisement) => $references->push(
                $this->reference('Advertisement', $advertisement->id, $advertisement->name, [
                    Advertisement::PLACEMENTS[$advertisement->placement] ?? $advertisement->placement,
                ])
            ));

        return $this->resolvedAttachmentReferences = $references->values();
    }

    public function attachmentLabels(): array
    {
        return $this->attachmentReferences()
            ->map(fn (array $reference): string => sprintf(
                '%s: %s (%s)',
                $reference['type'],
                $reference['title'],
                implode(', ', $reference['contexts']),
            ))
            ->all();
    }

    public function isAttached(): bool
    {
        return $this->attachmentReferences()->isNotEmpty();
    }

    protected function applyContentCandidateScope($query): void
    {
        $query->where('content', 'like', '%media_id%');

        if (filled($this->file_path)) {
            $query->orWhere('content', 'like', '%'.$this->file_path.'%');
        }
    }

    protected function contentReferencesMedia(?string $content): bool
    {
        if (blank($content)) {
            return false;
        }

        if (filled($this->file_path) && str_contains($content, $this->file_path)) {
            return true;
        }

        $normalized = html_entity_decode(str_replace('\\"', '"', $content), ENT_QUOTES | ENT_HTML5);
        $mediaId = preg_quote((string) $this->getKey(), '/');

        return preg_match('/["\']?media_id["\']?\s*[:=]\s*["\']?'.$mediaId.'(?!\d)/i', $normalized) === 1;
    }

    protected function reference(string $type, int $id, string $title, array $contexts): array
    {
        return compact('type', 'id', 'title', 'contexts');
    }
}
