<?php

namespace App\Console\Commands;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Comment;
use App\Models\GuestSubmission;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupAbhivyakti extends Command
{
    protected $signature = 'abhivyakti:backup {--keep=14}';

    protected $description = 'Create a compressed JSON backup of Abhivyakti editorial data';

    public function handle(): int
    {
        $payload = [
            'created_at' => now()->toAtomString(),
            'users' => User::all()->makeHidden(['password', 'remember_token'])->toArray(),
            'posts' => Post::withTrashed()->with(['categories:id', 'tags:id'])->get()->toArray(),
            'categories' => Category::all()->toArray(),
            'comments' => Comment::all()->toArray(),
            'guest_submissions' => GuestSubmission::all()->toArray(),
            'advertisements' => Advertisement::all()->toArray(),
            'tags' => Tag::all()->toArray(),
            'media' => Media::all()->toArray(),
            'menu_items' => MenuItem::all()->toArray(),
            'subscribers' => Subscriber::all()->toArray(),
        ];

        $disk = Storage::disk('local');
        $path = 'backups/abhivyakti-'.now()->format('Y-m-d-His').'.json.gz';
        $disk->put($path, gzencode(json_encode($payload, JSON_PRETTY_PRINT), 9));

        collect($disk->files('backups'))
            ->filter(fn (string $file) => str_starts_with(basename($file), 'abhivyakti-'))
            ->sortDesc()
            ->slice((int) $this->option('keep'))
            ->each(fn (string $file) => $disk->delete($file));

        $this->info("Backup created: {$path}");

        return self::SUCCESS;
    }
}
