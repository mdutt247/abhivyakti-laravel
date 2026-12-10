<?php

namespace App\Filament\RichContentBlocks;

use App\Models\Media;
use App\Support\MediaLibrary;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Illuminate\Database\Eloquent\Builder;

class InlineMediaBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'inline-media';
    }

    public static function getLabel(): string
    {
        return 'Inline Image';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('Select an existing Media Library image or upload a new image to insert here.')
            ->schema([
                Select::make('media_id')
                    ->label('Select Existing Image')
                    ->options(fn () => static::availableImages()->pluck('file_name', 'id'))
                    ->searchable()
                    ->preload()
                    ->required(fn ($get): bool => blank($get('new_image')))
                    ->helperText('Leave empty when uploading a new image below.'),
                FileUpload::make('new_image')
                    ->label('Upload New Image')
                    ->image()
                    ->disk('public')
                    ->directory(fn (): string => 'media/' . now()->format('Y/m'))
                    ->visibility('public')
                    ->imageEditor()
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                        'image/gif',
                    ])
                    ->maxSize(5120)
                    ->required(fn ($get): bool => blank($get('media_id')))
                    ->helperText('The upload will also be saved to the Media Library for future use.'),
                TextInput::make('alt_text')
                    ->label('Alt Text')
                    ->helperText('Describe the image for accessibility and SEO.')
                    ->maxLength(255),
                Textarea::make('caption')
                    ->rows(3),
            ])
            ->mutateDataUsing(function (array $data): array {
                if (filled($data['new_image'] ?? null)) {
                    $media = MediaLibrary::createImageFromStoredFile(
                        path: $data['new_image'],
                        userId: auth()->id(),
                        altText: $data['alt_text'] ?? null,
                        caption: $data['caption'] ?? null,
                    );

                    $data['media_id'] = $media->id;
                }

                unset($data['new_image']);

                return $data;
            });
    }

    public static function getPreviewLabel(array $config): string
    {
        return 'Media Library Image';
    }

    public static function toPreviewHtml(array $config): ?string
    {
        return static::render($config);
    }

    public static function toHtml(array $config, array $data): ?string
    {
        return static::render($config);
    }

    protected static function render(array $config): string
    {
        $media = Media::query()->find($config['media_id'] ?? null);

        if (! $media || $media->media_type !== 'image') {
            return '';
        }

        return view('frontend.partials.inline-media', [
            'media' => $media,
            'altText' => filled($config['alt_text'] ?? null)
                ? $config['alt_text']
                : ($media->alt_text ?: $media->file_name),
            'caption' => filled($config['caption'] ?? null)
                ? $config['caption']
                : $media->caption,
        ])->render();
    }

    protected static function availableImages(): Builder
    {
        return Media::query()
            ->where('media_type', 'image')
            ->when(
                auth()->user()?->role === 'author',
                fn (Builder $query) => $query->where('user_id', auth()->id()),
            )
            ->latest();
    }
}
