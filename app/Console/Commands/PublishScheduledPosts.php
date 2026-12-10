<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;

class PublishScheduledPosts extends Command
{
    protected $signature = 'posts:publish-scheduled';

    protected $description = 'Mark scheduled posts as published when their publish time is reached';

    public function handle(): int
    {
        $publishedCount = Post::query()
            ->where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => 'published']);

        $this->info("Published {$publishedCount} scheduled post(s).");

        return self::SUCCESS;
    }
}
