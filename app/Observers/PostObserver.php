<?php

namespace App\Observers;

use App\Models\Post;

class PostObserver
{
    public function updating(Post $post): void
    {
        $tracked = ['title', 'slug', 'excerpt', 'content', 'status', 'published_at', 'meta_title', 'meta_description'];

        if (! $post->isDirty($tracked)) {
            return;
        }

        $post->revisions()->create([
            'user_id' => auth()->id(),
            'snapshot' => collect($post->getOriginal())->only($tracked)->all(),
        ]);
    }
}
