<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Models\Media;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
// use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

// class MediaForm
// {
//     public static function configure(Schema $schema): Schema
//     {
//         return $schema
//             ->components([

//                 Section::make('Upload Media')
//                     ->schema([

//                         FileUpload::make('file_path')
//                             ->label('Media File')
//                             ->image()
//                             ->required()
//                             ->disk('public')
//                             ->directory('media')
//                             ->visibility('public')
//                             ->imageEditor()
//                             ->downloadable()
//                             ->openable()
//                             ->imagePreviewHeight('250')
//                             ->saveUploadedFileUsing(function ($file) {

//                                 $image = Image::read($file);

//                                 $filename = Str::uuid() . '.webp';

//                                 $path = 'media/' . $filename;

//                                 Storage::disk('public')->put(
//                                     $path,
//                                     $image->toWebp(85)
//                                 );

//                                 return $path;
//                             })
//                             ->deleteUploadedFileUsing(function ($file) {

//                                 if (Storage::disk('public')->exists($file)) {

//                                     Storage::disk('public')->delete($file);
//                                 }
//                             })

//                             ->columnSpanFull(),

//                     ]),

//                 Section::make('Media Information')
//                     ->schema([

//                         TextInput::make('file_name')
//                             ->required()
//                             ->maxLength(255),

//                         Select::make('media_type')
//                             ->options([
//                                 'image' => 'Image',
//                                 'video' => 'Video',
//                                 'document' => 'Document',
//                             ])
//                             ->default('image')
//                             ->native(false)
//                             ->required(),

//                         TextInput::make('alt_text')
//                             ->label('Alt Text')
//                             ->maxLength(255),

//                         Textarea::make('caption')
//                             ->rows(3)
//                             ->columnSpanFull(),

//                         Hidden::make('mime_type'),

//                         Hidden::make('file_size'),

//                     ])
//                     ->columns(2),

//             ]);
//     }
// }
class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Upload Media')
                    ->schema([

                        FileUpload::make('file_path')
                            ->label('Media File')
                            ->image()
                            ->required()
                            ->disk('public')
                            ->directory('media')
                            ->visibility('public')
                            ->imageEditor()
                            ->downloadable()
                            ->openable()
                            ->imagePreviewHeight('250')

                            ->saveUploadedFileUsing(function ($file) {

                                $image = (new ImageManager(new Driver))->read($file);

                                // $filename = Str::uuid() . '.webp';

                                // $path = 'media/' . $filename;
                                $filename = Str::ulid().'.webp';

                                $path = 'media/'.now()->format('Y/m').'/'.$filename;

                                Storage::disk('public')->put(
                                    $path,
                                    $image->toWebp(85)
                                );

                                return $path;
                            })

                            ->deleteUploadedFileUsing(function ($file) {

                                if (
                                    $file &&
                                    Storage::disk('public')->exists($file)
                                ) {
                                    Storage::disk('public')->delete($file);
                                }
                            })

                            ->columnSpanFull(),

                    ]),

                Section::make('Media Information')
                    ->schema([

                        TextInput::make('file_name')
                            ->required()
                            ->maxLength(255),

                        Select::make('user_id')
                            ->label('Uploaded By')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn () => auth()->user()?->role === 'admin'),

                        Select::make('media_type')
                            ->options([
                                'image' => 'Image',
                                'video' => 'Video',
                                'document' => 'Document',
                            ])
                            ->default('image')
                            ->required(),

                        TextInput::make('alt_text')
                            ->label('Alt Text')
                            ->maxLength(255),

                        Textarea::make('caption')
                            ->rows(3)
                            ->columnSpanFull(),

                        Hidden::make('mime_type'),

                        Hidden::make('file_size'),

                    ])
                    ->columns(2),

                Section::make('Usage and deletion')
                    ->description('Attached media cannot be deleted. Remove it from every listed item first.')
                    ->schema([
                        TextEntry::make('attachment_labels')
                            ->label('Attached to')
                            ->state(fn (?Media $record): array => $record?->attachmentLabels() ?: ['Not attached — safe to delete.'])
                            ->bulleted(),
                    ])
                    ->visible(fn (?Media $record): bool => $record !== null),

            ]);
    }
}
