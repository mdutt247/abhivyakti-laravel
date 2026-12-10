<?php

namespace App\Models;

use App\Filament\RichContentBlocks\InlineMediaBlock;
use App\Support\Seo;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model implements HasRichContent
{
    use InteractsWithRichContent;
    use SoftDeletes;

    public const TYPES = [
        'creative-work' => 'Creative Work',
        'essay' => 'Essay',
        'review' => 'Review',
        'interview' => 'Interview',
        'editorial' => 'Editorial',
        'announcement' => 'Announcement',
    ];

    public const LEGACY_TYPES = [
        'article' => 'Article (legacy)',
        'analysis' => 'Analysis (legacy)',
        'explainer' => 'Explainer (legacy)',
        'policy-brief' => 'Policy (legacy)',
    ];

    public static function typeOptions(): array
    {
        return trans('ui.post_type_labels');
    }

    public static function allTypeOptions(): array
    {
        return self::LEGACY_TYPES + self::typeOptions();
    }

    protected $fillable = [
        'user_id',
        'featured_media_id',
        'title',
        'slug',
        'post_type',
        'excerpt',
        'content',
        'status',
        'published_at',
        'views',
        'reading_time',
        'is_featured',
        'is_top_pick',
        'sort_order',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_top_pick' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $post): void {
            if (blank($post->post_type)) {
                $post->post_type = 'creative-work';
            }
        });
    }

    protected function setUpRichContent(): void
    {
        $this->registerRichContent('content')
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->customBlocks([
                InlineMediaBlock::class,
            ]);
    }

    protected function metaDescription(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => filled($value) ? Seo::description($value) : null,
        );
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

    public function featuredMedia()
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function revisions()
    {
        return $this->hasMany(PostRevision::class)->latest();
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function approvedComments()
    {
        return $this->comments()
            ->approved()
            ->whereNull('parent_id')
            ->oldest();
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopePublished($query)
    {
        return $query->whereIn('status', ['published', 'scheduled'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeTopPicks($query)
    {
        return $query->where('is_top_pick', true);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getPublicUrlAttribute(): string
    {
        $category = $this->relationLoaded('categories')
            ? $this->categories->sortBy('id')->first()
            : $this->categories()->orderBy('categories.id')->first();

        return $category && in_array($category->slug, Category::LEGACY_SLUGS, true)
            ? route('legacy.post', [$category, $this])
            : route('post.show', $this);
    }
}
