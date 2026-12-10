<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Media;
use App\Support\EditorialPromotion;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\URL;

// class EditPost extends EditRecord
// {
//     protected static string $resource = PostResource::class;

//     protected function mutateFormDataBeforeSave(array $data): array
//     {
//         if (
//             $data['status'] === 'published' &&
//             empty($data['published_at'])
//         ) {
//             $data['published_at'] = now();
//         }

//         return $data;
//     }

//     protected function getHeaderActions(): array
//     {
//         return [
//             DeleteAction::make(),
//             ForceDeleteAction::make(),
//             RestoreAction::make(),
//         ];
//     }
// }
class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = EditorialPromotion::protect($data, auth()->user(), $this->record);

        if (auth()->user()?->role === 'author') {
            $data['user_id'] = auth()->id();
        }
        /*
        |--------------------------------------------------------------------------
        | PUBLISH DATE
        |--------------------------------------------------------------------------
        */

        if (
            $data['status'] === 'published' &&
            empty($data['published_at'])
        ) {
            $data['published_at'] = now();
        }

        /*
        |--------------------------------------------------------------------------
        | FEATURED IMAGE UPLOAD
        |--------------------------------------------------------------------------
        */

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

            /*
            |--------------------------------------------------------------------------
            | MAIN IMAGE
            |--------------------------------------------------------------------------
            */

            Storage::disk('public')->put(
                $mainPath,
                (string) $image
                    ->scaleDown(width: 1400)
                    ->toWebp(85)
            );

            /*
            |--------------------------------------------------------------------------
            | THUMBNAIL
            |--------------------------------------------------------------------------
            */

            $thumb = $image->scaleDown(width: 500);

            Storage::disk('public')->put(
                $thumbPath,
                (string) $thumb->toWebp(75)
            );

            /*
            |--------------------------------------------------------------------------
            | CREATE MEDIA RECORD
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | ASSIGN TO POST
            |--------------------------------------------------------------------------
            */

            $data['featured_media_id'] = $media->id;

            /*
            |--------------------------------------------------------------------------
            | CLEAN TEMP FILE
            |--------------------------------------------------------------------------
            */

            Storage::disk('public')->delete($uploadedImage);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->url(fn () => URL::temporarySignedRoute('post.preview', now()->addHour(), ['post' => $this->record]))
                ->openUrlInNewTab(),
            Action::make('revisions')
                ->badge(fn () => $this->record->revisions()->count())
                ->modalHeading('Post revisions')
                ->modalContent(fn () => view('filament.posts.revisions', ['revisions' => $this->record->revisions()->take(20)->get()]))
                ->modalSubmitAction(false),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
