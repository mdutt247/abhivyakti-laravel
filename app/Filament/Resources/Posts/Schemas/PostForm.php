<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\RichContentBlocks\InlineMediaBlock;
use App\Models\Post;
use App\Support\ReadingTime;
use App\Support\Seo;
use App\Support\UniqueSlug;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Tabs::make('Post Tabs')
                    ->tabs([

                        /*
                        |--------------------------------------------------------------------------
                        | CONTENT TAB
                        |--------------------------------------------------------------------------
                        */

                        Tab::make('Content')
                            ->schema([

                                Grid::make(2)
                                    ->schema([

                                        TextInput::make('title')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (
                                                $state,
                                                callable $set,
                                                callable $get,
                                                $record
                                            ) {

                                                /*
                                                |--------------------------------------------------------------------------
                                                | AUTO SLUG
                                                |--------------------------------------------------------------------------
                                                */

                                                $set(
                                                    'slug',
                                                    UniqueSlug::generate(
                                                        $state,
                                                        $record?->id
                                                    )
                                                );

                                                /*
                                                |--------------------------------------------------------------------------
                                                | AUTO SEO TITLE
                                                |--------------------------------------------------------------------------
                                                */

                                                if (! $get('meta_title')) {

                                                    $set(
                                                        'meta_title',
                                                        Str::limit(
                                                            $state,
                                                            60,
                                                            ''
                                                        )
                                                    );
                                                }
                                            }),

                                        TextInput::make('slug')
                                            ->required()
                                            ->unique(ignoreRecord: true),

                                    ])
                                    ->columnSpanFull(),

                                Textarea::make('excerpt')
                                    ->rows(4)
                                    ->maxLength(255)
                                    ->columnSpanFull()
                                    ->live(onBlur: true)

                                    ->helperText(
                                        fn ($state) => Str::length($state ?? '').
                                            ' / 255 characters'
                                    )

                                    ->afterStateUpdated(function (
                                        $state,
                                        callable $set,
                                        callable $get
                                    ) {

                                        /*
                                        |--------------------------------------------------------------------------
                                        | AUTO META DESCRIPTION
                                        |--------------------------------------------------------------------------
                                        */

                                        if (
                                            ! $get('meta_description') &&
                                            $state
                                        ) {

                                            $set(
                                                'meta_description',
                                                Seo::description($state)
                                            );
                                        }
                                    }),

                                RichEditor::make('content')
                                    ->label('Post Content')
                                    ->required()
                                    ->columnSpanFull()
                                    ->helperText(
                                        'Place the cursor where the image should appear. Use Attach files for a quick upload, or Inline Image under custom blocks to select or upload a reusable Media Library image.'
                                    )

                                    ->toolbarButtons([
                                        ['h2', 'h3'],
                                        [
                                            'alignStart',
                                            'alignCenter',
                                            'alignEnd',
                                        ],
                                        [
                                            'bold',
                                            'italic',
                                            'underline',
                                            'strike',
                                            'link',
                                        ],
                                        [
                                            'bulletList',
                                            'orderedList',
                                        ],
                                        [
                                            'blockquote',
                                            'codeBlock',
                                        ],
                                        [
                                            'table',
                                            'attachFiles',
                                            'customBlocks',
                                        ],
                                        [
                                            'undo',
                                            'redo',
                                        ],
                                    ])

                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory(fn () => 'posts/content/'.now()->format('Y/m'))
                                    ->fileAttachmentsVisibility('public')
                                    ->fileAttachmentsAcceptedFileTypes([
                                        'image/jpeg',
                                        'image/png',
                                        'image/webp',
                                        'image/gif',
                                    ])
                                    ->fileAttachmentsMaxSize(5120)
                                    ->resizableImages()
                                    ->customBlocks([
                                        InlineMediaBlock::class,
                                    ])

                                    ->afterStateUpdated(
                                        fn ($state, $set) => $set(
                                            'reading_time',
                                            ReadingTime::calculate($state)
                                        )
                                    )

                                    ->live(),

                            ]),

                        /*
                        |--------------------------------------------------------------------------
                        | CLASSIFICATION TAB
                        |--------------------------------------------------------------------------
                        */

                        Tab::make('Classification')
                            ->schema([

                                Select::make('post_type')
                                    ->label(fn (): string => __('ui.content_format'))
                                    ->helperText(fn (): string => __('ui.content_format_help'))
                                    ->options(fn (): array => Post::typeOptions())
                                    ->default('creative-work')
                                    ->required(),

                                Select::make('categories')
                                    ->relationship('categories', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Select::make('tags')
                                    ->relationship('tags', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),

                            ]),

                        /*
                        |--------------------------------------------------------------------------
                        | MEDIA TAB
                        |--------------------------------------------------------------------------
                        */

                        Tab::make('Media')
                            ->schema([

                                Section::make('Featured Media')
                                    ->description(
                                        'Select existing media or upload a new featured image.'
                                    )
                                    ->schema([

                                        Select::make('featured_media_id')
                                            ->label('Select Existing Media')
                                            ->relationship(
                                                'featuredMedia',
                                                'file_name'
                                            )
                                            ->searchable()
                                            ->preload(),

                                        FileUpload::make('new_featured_image')
                                            ->label('Upload New Featured Image')
                                            ->preserveFilenames()
                                            ->image()
                                            ->disk('public')
                                            ->directory('temp')
                                            ->visibility('public')
                                            ->imageEditor()
                                            ->previewable()
                                            ->openable()
                                            ->downloadable()
                                            ->helperText(
                                                'Uploading a new image will automatically create a Media Library entry.'
                                            ),

                                        TextInput::make('new_featured_image_alt')
                                            ->label('Alt Text')
                                            ->helperText(
                                                'Important for SEO and accessibility.'
                                            )
                                            ->maxLength(255),

                                        Textarea::make('new_featured_image_caption')
                                            ->label('Image Caption')
                                            ->rows(3),

                                    ]),

                            ]),

                        /*
                        |--------------------------------------------------------------------------
                        | PUBLISHING TAB
                        |--------------------------------------------------------------------------
                        */

                        Tab::make('Publishing')
                            ->schema([

                                Grid::make(2)
                                    ->schema([

                                        Select::make('status')
                                            ->options([
                                                'draft' => 'Draft',
                                                'published' => 'Published',
                                                'scheduled' => 'Scheduled',
                                                'archived' => 'Archived',
                                            ])
                                            ->default('draft')
                                            ->required()
                                            ->live(),

                                        DateTimePicker::make('published_at')
                                            ->visible(
                                                fn ($get) => in_array(
                                                    $get('status'),
                                                    [
                                                        'published',
                                                        'scheduled',
                                                    ]
                                                )
                                            )
                                            ->default(now()),

                                    ]),

                                Select::make('user_id')
                                    ->label('Author')
                                    ->relationship('user', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->default(fn () => Auth::id())
                                    ->required(),

                                TextInput::make('reading_time')
                                    ->numeric()
                                    ->suffix('min')
                                    ->dehydrated(),

                                Grid::make(3)
                                    ->visible(fn (): bool => Auth::user()?->canManageTaxonomy() ?? false)
                                    ->schema([

                                        Toggle::make('is_featured')
                                            ->label('Featured Post'),

                                        Toggle::make('is_top_pick')
                                            ->label('Top Pick'),

                                        TextInput::make('sort_order')
                                            ->label('Curated Display Order')
                                            ->helperText('Lower numbers appear first among featured posts and top picks.')
                                            ->numeric()
                                            ->default(0),

                                    ]),

                            ]),

                        /*
                        |--------------------------------------------------------------------------
                        | SEO TAB
                        |--------------------------------------------------------------------------
                        */

                        Tab::make('SEO')
                            ->schema([

                                Section::make('SEO Metadata')
                                    ->description(
                                        'Search engine preview & metadata'
                                    )
                                    ->schema([

                                        TextInput::make('meta_title')
                                            ->maxLength(60)
                                            ->live()

                                            ->helperText(
                                                fn ($state) => Str::length($state ?? '').
                                                    ' / 60 characters'
                                            ),

                                        Textarea::make('meta_description')
                                            ->rows(3)
                                            ->maxLength(160)
                                            ->live()

                                            ->helperText(
                                                fn ($state) => Str::length($state ?? '').
                                                    ' / 160 characters'
                                            ),

                                        TextInput::make('meta_keywords')
                                            ->label('Meta Keywords')
                                            ->helperText(
                                                'Comma-separated keywords'
                                            ),

                                        TextInput::make('canonical_url')
                                            ->url()
                                            ->placeholder(
                                                'https://example.com/post-url'
                                            ),

                                    ]),

                            ]),

                    ])
                    ->columnSpanFull(),

            ]);
    }
}
