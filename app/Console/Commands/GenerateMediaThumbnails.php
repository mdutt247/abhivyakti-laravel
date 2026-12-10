<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class GenerateMediaThumbnails extends Command
{
    protected $signature = 'media:generate-thumbnails {--force}';
    protected $description = 'Generate responsive thumbnails for existing media images';

    public function handle(): int
    {
        Media::query()->where('media_type', 'image')->eachById(function (Media $media): void {
            if ($media->thumbnail_path && ! $this->option('force')) {
                return;
            }

            if (! Storage::disk('public')->exists($media->file_path)) {
                $this->warn("Missing: {$media->file_path}");
                return;
            }

            rescue(function () use ($media): void {
                $path = 'media/thumbs/' . now()->format('Y/m') . '/' . Str::ulid() . '.webp';
                $image = (new ImageManager(new Driver))
                    ->read(Storage::disk('public')->path($media->file_path))
                    ->scaleDown(width: 600);
                Storage::disk('public')->put($path, (string) $image->toWebp(75));
                $media->updateQuietly(['thumbnail_path' => $path]);
                $this->line("Generated: {$path}");
            }, report: true);
        });

        return self::SUCCESS;
    }
}
