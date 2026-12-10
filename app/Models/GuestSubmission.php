<?php

namespace App\Models;

use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestSubmission extends Model
{
    public const STATUSES = [
        'pending' => 'Pending review',
        'approved' => 'Draft created',
        'rejected' => 'Rejected',
        'spam' => 'Spam',
    ];

    protected $fillable = [
        'category_id', 'post_id', 'reviewed_by', 'author_name', 'author_email',
        'author_bio', 'title', 'post_type', 'excerpt', 'content', 'status',
        'editorial_notes', 'ip_address', 'user_agent', 'reviewed_at',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createDraft(int $reviewerId): Post
    {
        return DB::transaction(function () use ($reviewerId): Post {
            if ($this->post_id) {
                return $this->post()->firstOrFail();
            }

            $author = User::firstOrCreate(
                ['email' => $this->author_email],
                [
                    'name' => $this->author_name,
                    'bio' => $this->author_bio,
                    'password' => Str::password(32),
                    'role' => 'author',
                ],
            );

            $post = Post::create([
                'user_id' => $author->id,
                'title' => $this->title,
                'slug' => UniqueSlug::generate($this->title),
                'post_type' => $this->post_type,
                'excerpt' => $this->excerpt,
                'content' => nl2br(e($this->content)),
                'status' => 'draft',
            ]);

            if ($this->category_id) {
                $post->categories()->sync([$this->category_id]);
            }

            $this->update([
                'post_id' => $post->id,
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            return $post;
        });
    }
}
