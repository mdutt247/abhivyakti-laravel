<?php

namespace App\Models;

use App\Support\Seo;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Page extends Model implements HasRichContent
{
    use InteractsWithRichContent;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'meta_title', 'meta_description', 'is_published',
    ];

    protected $casts = ['is_published' => 'boolean'];

    protected function metaDescription(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => filled($value) ? Seo::description($value) : null,
        );
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    public function getPublicUrlAttribute(): string
    {
        return match ($this->slug) {
            'disclaimer' => route('legacy.disclaimer'),
            'use-of-cookies' => route('legacy.cookies'),
            default => route('page.show', $this),
        };
    }
}
