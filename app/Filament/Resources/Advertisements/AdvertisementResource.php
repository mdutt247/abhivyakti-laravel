<?php

namespace App\Filament\Resources\Advertisements;

use App\Filament\Resources\Advertisements\Pages\CreateAdvertisement;
use App\Filament\Resources\Advertisements\Pages\EditAdvertisement;
use App\Filament\Resources\Advertisements\Pages\ListAdvertisements;
use App\Models\Advertisement;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AdvertisementResource extends Resource
{
    protected static ?string $model = Advertisement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Advertisement')->schema([
                TextInput::make('name')->required()->maxLength(255),
                Select::make('placement')->options(Advertisement::PLACEMENTS)->required(),
                Select::make('media_id')
                    ->label('Banner image')
                    ->relationship('media', 'file_name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('destination_url')->url()->maxLength(255),
                TextInput::make('alt_text')->maxLength(255),
                TextInput::make('sort_order')->numeric()->default(0)->required(),
                Toggle::make('is_active')->default(true),
            ])->columns(2),
            Section::make('Schedule')->schema([
                DateTimePicker::make('starts_at')->label('Starts at'),
                DateTimePicker::make('ends_at')->label('Ends at')->after('starts_at'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('media.file_path')->label('Banner')->disk('public')->height(50),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('placement')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Advertisement::PLACEMENTS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'header_banner' => 'primary',
                        'homepage_sidebar' => 'info',
                        'post_after_content' => 'success',
                        'footer_banner' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('starts_at')->dateTime()->placeholder('Immediately')->sortable(),
                TextColumn::make('ends_at')->dateTime()->placeholder('No end date')->sortable(),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->filters([
                SelectFilter::make('placement')->options(Advertisement::PLACEMENTS),
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdvertisements::route('/'),
            'create' => CreateAdvertisement::route('/create'),
            'edit' => EditAdvertisement::route('/{record}/edit'),
        ];
    }
}
