<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $recordRouteKeyName = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profile')->schema([
                FileUpload::make('avatar_path')
                    ->label('Avatar')
                    ->image()
                    ->disk('public')
                    ->directory('avatars')
                    ->visibility('public')
                    ->imageEditor()
                    ->circleCropper()
                    ->imagePreviewHeight('160')
                    ->helperText('Select and crop the image, then click Save changes to attach it to this user.')
                    ->maxSize(2048),
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                Textarea::make('bio')->rows(5)->columnSpanFull(),
            ])->columns(2),
            Section::make('Account')->schema([
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('password')->password()->required(fn (string $operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state)),
                Select::make('role')->options(['admin' => 'Administrator', 'editor' => 'Editor', 'author' => 'Author'])->required(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('avatar_path')
                ->label('Avatar')
                ->getStateUsing(fn (User $record): ?string => filled($record->avatar_path) && Storage::disk('public')->exists($record->avatar_path)
                    ? $record->avatar_path
                    : null)
                ->defaultImageUrl(asset('images/avatar-placeholder.svg'))
                ->alt(fn (User $record): string => $record->name)
                ->disk('public')
                ->circular(),
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('role')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'admin' => 'danger',
                    'editor' => 'info',
                    'author' => 'success',
                    default => 'gray',
                }),
            TextColumn::make('posts_count')->counts('posts'),
            TextColumn::make('email_verified_at')->label('Verified')->dateTime()->placeholder('Not verified')->toggleable(),
            TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->recordActions([
            EditAction::make()
                ->url(fn (User $record): string => static::getUrl('edit', ['record' => $record->getKey()])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/'), 'create' => CreateUser::route('/create'), 'edit' => EditUser::route('/{record}/edit')];
    }
}
