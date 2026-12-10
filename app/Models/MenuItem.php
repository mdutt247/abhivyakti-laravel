<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public const LOCATIONS = [
        'header' => 'Header Links',
        'primary' => 'Primary Navigation',
        'footer_about' => 'Footer: About',
        'footer_policy' => 'Footer: Categories',
        'footer_legal' => 'Footer: Legal',
    ];

    protected $fillable = [
        'parent_id',
        'category_id',
        'page_id',
        'post_type',
        'label',
        'location',
        'link_type',
        'url',
        'target',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getResolvedUrlAttribute(): string
    {
        return match ($this->link_type) {
            'home' => route('home'),
            'category' => $this->category?->public_url ?: '#',
            'page' => $this->page?->public_url ?: '#',
            'post_type' => $this->post_type ? route('post-type.show', $this->post_type) : '#',
            'authors' => route('author.index'),
            default => $this->url ?: '#',
        };
    }
}
