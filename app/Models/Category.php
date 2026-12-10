<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    public const LEGACY_SLUGS = [
        'hasya-vyang',
        'kahani',
        'kavita-shayari',
        'natak',
        'stambha-column',
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
        'indexable',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'indexable' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function posts()
    {
        return $this->belongsToMany(Post::class);
    }

    public function getPublicUrlAttribute(): string
    {
        return in_array($this->slug, self::LEGACY_SLUGS, true)
            ? route('legacy.category', $this)
            : route('category.show', $this);
    }
}
