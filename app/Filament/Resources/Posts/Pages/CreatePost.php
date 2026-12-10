<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Media;
use App\Support\EditorialPromotion;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

// class CreatePost extends CreateRecord
// {
//     protected static string $resource = PostResource::class;

//     protected function mutateFormDataBeforeCreate(array $data): array
//     {
//         if (
//             $data['status'] === 'published' &&
//             empty($data['published_at'])
//         ) {
//             $data['published_at'] = now();
//         }

//         return $data;
//     }
// }
class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = EditorialPromotion::protect($data, auth()->user());

        if (auth()->user()?->role === 'author') {
            $data['user_id'] = auth()->id();
        }

        if (
            $data['status'] === 'published' &&
            empty($data['published_at'])
        ) {
            $data['published_at'] = now();
        }

        $uploadedImage = $this->form->getState()['new_featured_image'] ?? null;

        if ($uploadedImage) {

            $manager = new ImageManager(new Driver());

            $image = $manager->read(
                Storage::disk('public')->path($uploadedImage)
            );

            $ulid = (string) Str::ulid();

            $mainPath = 'media/' .
                now()->format('Y/m') .
                "/{$ulid}.webp";

            $thumbPath = 'media/thumbs/' .
                now()->format('Y/m') .
                "/{$ulid}.webp";

            Storage::disk('public')->put(
                $mainPath,
                (string) $image
                    ->scaleDown(width: 1400)
                    ->toWebp(85)
            );

            $thumb = $image->scaleDown(width: 500);

            Storage::disk('public')->put(
                $thumbPath,
                (string) $thumb->toWebp(75)
            );

            // $media = Media::create([

            //     'user_id' => auth()->id(),

            //     // 'file_name' => pathinfo(
            //     //     $uploadedImage,
            //     //     PATHINFO_FILENAME
            //     // ),
            //     'file_name' => pathinfo(
            //         basename($uploadedImage),
            //         PATHINFO_FILENAME
            //     ),

            //     'file_path' => $mainPath,

            //     'mime_type' => 'image/webp',

            //     'file_size' => Storage::disk('public')
            //         ->size($mainPath),

            //     'media_type' => 'image',

            // ]);
            $media = Media::create([

                'user_id' => auth()->id(),

                'file_name' => pathinfo(
                    basename($uploadedImage),
                    PATHINFO_FILENAME
                ),

                'file_path' => $mainPath,

                'mime_type' => 'image/webp',

                'file_size' => Storage::disk('public')
                    ->size($mainPath),

                'media_type' => 'image',

                'alt_text' => $data['new_featured_image_alt'] ?? null,

                'caption' => $data['new_featured_image_caption'] ?? null,

            ]);

            $data['featured_media_id'] = $media->id;

            Storage::disk('public')->delete($uploadedImage);
        }

        return $data;
    }
}
