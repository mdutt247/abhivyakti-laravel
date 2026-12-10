<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

class MediaLibrary
{
    public static function createImageFromStoredFile(
        string $path,
        ?int $userId = null,
        ?string $altText = null,
        ?string $caption = null,
    ): Media {
        $disk = Storage::disk('public');

        return Media::create([
            'user_id' => $userId,
            'file_name' => pathinfo(basename($path), PATHINFO_FILENAME),
            'file_path' => $path,
            'mime_type' => $disk->mimeType($path),
            'file_size' => $disk->size($path),
            'alt_text' => $altText,
            'caption' => $caption,
            'media_type' => 'image',
        ]);
    }
}
