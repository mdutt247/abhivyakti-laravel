<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WordPressImport extends Model
{
    protected $table = 'wordpress_imports';

    protected $fillable = [
        'source_hash',
        'source_url',
        'resource_type',
        'wordpress_id',
        'local_type',
        'local_id',
        'imported_at',
    ];

    protected $casts = [
        'imported_at' => 'datetime',
    ];
}
