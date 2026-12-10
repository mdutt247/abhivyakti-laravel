<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Comments\Pages\EditComment;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $recordTitleAttribute = 'author_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Comment')->schema([
                Select::make('status')->options(Comment::STATUSES)->required(),
                TextInput::make('author_name')->required()->maxLength(120),
                TextInput::make('author_email')->email()->required()->maxLength(255),
                TextInput::make('author_url')->url()->maxLength(255),
                Textarea::make('content')->required()->rows(8)->columnSpanFull(),
            ])->columns(2),
            Section::make('Moderation details')->schema([
                TextInput::make('post.title')->label('Post')->disabled()->dehydrated(false),
                DateTimePicker::make('approved_at')->disabled()->dehydrated(false),
                TextInput::make('ip_address')->disabled()->dehydrated(false),
                TextInput::make('user_agent')->disabled()->dehydrated(false)->columnSpanFull(),
            ])->columns(2)->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('author_name')->label('Author')->searchable()->sortable(),
                TextColumn::make('content')->limit(80)->wrap()->searchable(),
                TextColumn::make('post.title')->label('Post')->limit(45)->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'approved' => 'success',
                    'pending' => 'warning',
                    'rejected' => 'gray',
                    'spam' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('created_at')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Comment::STATUSES),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComments::route('/'),
            'edit' => EditComment::route('/{record}/edit'),
        ];
    }
}
