<?php

namespace App\Observers;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class MediaObserver
{
    public function creating(Media $media): void
    {
        if ($media->media_type !== 'image' || $media->thumbnail_path || ! Storage::disk('public')->exists($media->file_path)) {
            return;
        }

        rescue(function () use ($media): void {
            $date = $media->created_at ?: now();
            $path = 'media/thumbs/' . $date->format('Y/m') . '/' . Str::ulid() . '.webp';
            $image = (new ImageManager(new Driver))
                ->read(Storage::disk('public')->path($media->file_path))
                ->scaleDown(width: 600);
            Storage::disk('public')->put($path, (string) $image->toWebp(75));
            $media->thumbnail_path = $path;
        }, report: true);
    }
}
