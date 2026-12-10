<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Models\MenuItem;
use App\Models\Post;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Menu Item')
                ->schema([
                    TextInput::make('label')->required()->maxLength(255),
                    Select::make('location')->options(MenuItem::LOCATIONS)->required(),
                    Select::make('link_type')
                        ->options([
                            'home' => 'Home',
                            'category' => 'Category',
                            'page' => 'Page',
                            'post_type' => 'Post Type',
                            'authors' => 'Authors Directory',
                            'custom' => 'Custom URL',
                        ])
                        ->default('custom')
                        ->required()
                        ->live(),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->visible(fn ($get) => $get('link_type') === 'category')
                        ->required(fn ($get) => $get('link_type') === 'category'),
                    Select::make('post_type')
                        ->label(fn (): string => __('ui.content_format'))
                        ->options(fn (): array => Post::typeOptions())
                        ->visible(fn ($get) => $get('link_type') === 'post_type')
                        ->required(fn ($get) => $get('link_type') === 'post_type'),
                    Select::make('page_id')
                        ->label('Page')
                        ->relationship('page', 'title')
                        ->searchable()
                        ->preload()
                        ->visible(fn ($get) => $get('link_type') === 'page')
                        ->required(fn ($get) => $get('link_type') === 'page'),
                    TextInput::make('url')
                        ->label('Custom URL')
                        ->placeholder('/about or https://example.com')
                        ->visible(fn ($get) => $get('link_type') === 'custom')
                        ->required(fn ($get) => $get('link_type') === 'custom'),
                    Select::make('parent_id')
                        ->label('Parent Item')
                        ->relationship('parent', 'label')
                        ->searchable()
                        ->preload()
                        ->helperText('Optional. Parent and child should use the same location.'),
                    Select::make('target')
                        ->options(['_self' => 'Same tab', '_blank' => 'New tab'])
                        ->default('_self')
                        ->required(),
                    TextInput::make('sort_order')->numeric()->default(0)->required(),
                    Toggle::make('is_active')->default(true),
                ])
                ->columns(2),
        ]);
    }
}
