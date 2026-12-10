<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Category Information')
                    ->schema([

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                fn($state, callable $set) =>
                                $set('slug', Str::slug($state))
                            ),

                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true),

                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),

                    ])
                    ->columns(2),

                Section::make('Settings')
                    ->schema([

                        Toggle::make('is_active')
                            ->default(true),

                        Toggle::make('indexable')
                            ->default(true),

                    ])
                    ->columns(2),

                // TextInput::make('name')
                //     ->required(),
                // TextInput::make('slug')
                //     ->required(),
                // Toggle::make('is_active')
                //     ->required(),
                // Toggle::make('indexable')
                //     ->required(),
                // Textarea::make('description')
                //     ->columnSpanFull(),
            ]);
    }
}
