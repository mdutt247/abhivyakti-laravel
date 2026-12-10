<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class MigrateWordPressMedia extends Command
{
    protected $signature = 'media:migrate-wordpress
        {--dry-run : Show planned paths without changing files or records}
        {--quality=85 : WebP quality for full-size images}
        {--thumbnail-quality=75 : WebP quality for thumbnails}
        {--keep-public-originals : Keep the old public files after migration}';

    protected $description = 'Move imported WordPress images into dated WebP media folders';

    private string $backupRoot;

    private int $migrated = 0;

    private int $failed = 0;

    public function handle(): int
    {
        $this->backupRoot = 'media-migration-backups/' . now()->format('Y-m-d-His');

        $media = Media::query()
            ->where('media_type', 'image')
            ->where('file_path', 'like', 'media/wordpress/%')
            ->withMin('posts', 'published_at')
            ->orderBy('id')
            ->get();

        if ($media->isEmpty()) {
            $this->info('No WordPress media files require migration.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->table(
                ['ID', 'Current path', 'Planned WebP path'],
                $media->map(fn (Media $item): array => [
                    $item->id,
                    $item->file_path,
                    $this->targetPath($item, $this->mediaDate($item)),
                ])->all()
            );
            $this->info("{$media->count()} image(s) would be migrated.");

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($media->count());
        $bar->start();

        foreach ($media as $item) {
            try {
                $this->migrate($item);
                $this->migrated++;
            } catch (Throwable $exception) {
                report($exception);
                $this->failed++;
                $this->newLine();
                $this->error("Media {$item->id} failed: {$exception->getMessage()}");
            } finally {
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Migrated: {$this->migrated}; failed: {$this->failed}");
        $this->line("Private originals backup: storage/app/private/{$this->backupRoot}");

        return $this->failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function migrate(Media $media): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $oldPath = $media->file_path;
        $oldThumbnail = $media->thumbnail_path;

        throw_unless($public->exists($oldPath), "Source file is missing: {$oldPath}");

        $date = $this->mediaDate($media);
        $newPath = $this->targetPath($media, $date);
        $newThumbnail = $this->thumbnailPath($media, $date);

        $private->put("{$this->backupRoot}/public/{$oldPath}", $public->get($oldPath));
        if ($oldThumbnail && $public->exists($oldThumbnail)) {
            $private->put("{$this->backupRoot}/public/{$oldThumbnail}", $public->get($oldThumbnail));
        }

        $manager = new ImageManager(new Driver);
        $image = $manager->read($public->path($oldPath));
        $public->put(
            $newPath,
            (string) $image->scaleDown(width: 1400)->toWebp($this->quality('quality', 85))
        );
        $public->put(
            $newThumbnail,
            (string) $manager->read($public->path($oldPath))
                ->scaleDown(width: 600)
                ->toWebp($this->quality('thumbnail-quality', 75))
        );

        try {
            DB::transaction(function () use ($media, $oldPath, $oldThumbnail, $newPath, $newThumbnail, $public): void {
                $media->updateQuietly([
                    'file_name' => pathinfo($media->file_name, PATHINFO_FILENAME) . '.webp',
                    'file_path' => $newPath,
                    'thumbnail_path' => $newThumbnail,
                    'mime_type' => 'image/webp',
                    'file_size' => $public->size($newPath),
                ]);

                $this->replaceContentPath(Post::class, $oldPath, $newPath);
                $this->replaceContentPath(Page::class, $oldPath, $newPath);

                if ($oldThumbnail) {
                    $this->replaceContentPath(Post::class, $oldThumbnail, $newThumbnail);
                    $this->replaceContentPath(Page::class, $oldThumbnail, $newThumbnail);
                }
            });
        } catch (Throwable $exception) {
            $public->delete([$newPath, $newThumbnail]);

            throw $exception;
        }

        if (! $this->option('keep-public-originals')) {
            $public->delete(array_values(array_filter([$oldPath, $oldThumbnail])));
        }
    }

    private function replaceContentPath(string $modelClass, string $oldPath, string $newPath): void
    {
        $modelClass::query()
            ->where('content', 'like', "%{$oldPath}%")
            ->eachById(function (Model $record) use ($oldPath, $newPath): void {
                $record->updateQuietly([
                    'content' => str_replace($oldPath, $newPath, (string) $record->content),
                ]);
            });
    }

    private function mediaDate(Media $media): CarbonInterface
    {
        return Carbon::parse($media->posts_min_published_at ?: $media->created_at ?: now());
    }

    private function targetPath(Media $media, CarbonInterface $date): string
    {
        return 'media/' . $date->format('Y/m') . '/' . $this->targetFilename($media);
    }

    private function thumbnailPath(Media $media, CarbonInterface $date): string
    {
        return 'media/thumbs/' . $date->format('Y/m') . '/' . $this->targetFilename($media);
    }

    private function targetFilename(Media $media): string
    {
        $wordpressId = pathinfo($media->file_path, PATHINFO_FILENAME);
        $name = Str::slug(pathinfo($media->file_name, PATHINFO_FILENAME)) ?: "media-{$media->id}";

        return "{$wordpressId}-{$name}.webp";
    }

    private function quality(string $option, int $fallback): int
    {
        return max(1, min(100, (int) ($this->option($option) ?: $fallback)));
    }
}
