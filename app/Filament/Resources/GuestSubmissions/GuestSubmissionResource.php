<?php

namespace App\Filament\Resources\GuestSubmissions;

use App\Filament\Resources\GuestSubmissions\Pages\EditGuestSubmission;
use App\Filament\Resources\GuestSubmissions\Pages\ListGuestSubmissions;
use App\Models\GuestSubmission;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GuestSubmissionResource extends Resource
{
    protected static ?string $model = GuestSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Guest submissions';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Submission')->schema([
                TextInput::make('title')->required()->maxLength(255),
                Select::make('post_type')->options(Post::typeOptions())->required(),
                Select::make('category_id')->relationship('category', 'name')->searchable()->preload(),
                Select::make('status')->options(GuestSubmission::STATUSES)->required(),
                Textarea::make('excerpt')->rows(3)->columnSpanFull(),
                Textarea::make('content')->rows(18)->required()->columnSpanFull(),
            ])->columns(2),
            Section::make('Author')->schema([
                TextInput::make('author_name')->required()->maxLength(120),
                TextInput::make('author_email')->email()->required()->maxLength(255),
                Textarea::make('author_bio')->rows(4)->columnSpanFull(),
            ])->columns(2),
            Section::make('Editorial review')->schema([
                Textarea::make('editorial_notes')->rows(5)->columnSpanFull(),
                TextInput::make('post.title')->label('Created draft')->disabled()->dehydrated(false),
                TextInput::make('reviewer.name')->label('Reviewed by')->disabled()->dehydrated(false),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->limit(55)->weight('bold'),
                TextColumn::make('author_name')->label('Author')->searchable(),
                TextColumn::make('category.name')->label('Genre')->placeholder('Not selected'),
                TextColumn::make('post_type')->formatStateUsing(fn (string $state) => Post::allTypeOptions()[$state] ?? $state)->badge(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'pending' => 'warning',
                    'approved' => 'success',
                    'rejected' => 'gray',
                    'spam' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('created_at')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(GuestSubmission::STATUSES)])
            ->recordActions([EditAction::make()])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuestSubmissions::route('/'),
            'edit' => EditGuestSubmission::route('/{record}/edit'),
        ];
    }
}
