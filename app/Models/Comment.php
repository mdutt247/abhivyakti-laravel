<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Comment extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'spam' => 'Spam',
    ];

    protected $fillable = [
        'post_id',
        'parent_id',
        'moderated_by',
        'author_name',
        'author_email',
        'author_url',
        'content',
        'status',
        'ip_address',
        'user_agent',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function approvedReplies()
    {
        return $this->replies()->approved();
    }

    public function moderator()
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    protected static function booted(): void
    {
        static::saving(function (self $comment): void {
            if ($comment->status === 'approved' && $comment->getOriginal('status') !== 'approved') {
                $comment->approved_at ??= now();
                $comment->moderated_by ??= Auth::id();
            }

            if ($comment->status !== 'approved') {
                $comment->approved_at = null;
            }
        });
    }
}
