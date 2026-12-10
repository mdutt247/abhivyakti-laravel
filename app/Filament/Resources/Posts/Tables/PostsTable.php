<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Post;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                ImageColumn::make('featuredMedia.file_path')
                    ->label('Image')
                    ->disk('public')
                    ->visibility('public')
                    ->square(),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(60)
                    ->weight('bold'),

                TextColumn::make('post_type')
                    ->label(fn (): string => __('ui.content_format'))
                    ->formatStateUsing(fn (string $state): string => Post::allTypeOptions()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'creative-work' => 'primary',
                        'essay' => 'warning',
                        'review' => 'success',
                        'interview' => 'info',
                        'editorial' => 'danger',
                        'announcement' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'published' => 'success',
                        'scheduled' => 'warning',
                        'archived' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('categories.name')
                    ->badge()
                    ->color(fn (string $state): string => match (abs(crc32($state)) % 6) {
                        0 => 'primary',
                        1 => 'info',
                        2 => 'success',
                        3 => 'warning',
                        4 => 'danger',
                        default => 'gray',
                    })
                    ->separator(',')
                    ->limitList(2),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),

                IconColumn::make('is_top_pick')
                    ->label('Top Pick')
                    ->boolean(),

                TextColumn::make('reading_time')
                    ->suffix(' min'),

                TextColumn::make('views')
                    ->sortable()
                    ->numeric(),

                TextColumn::make('user.name')
                    ->label('Author')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('published_at')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'scheduled' => 'Scheduled',
                        'archived' => 'Archived',
                    ]),

                SelectFilter::make('post_type')
                    ->label(fn (): string => __('ui.content_format'))
                    ->options(fn (): array => Post::allTypeOptions()),

                TernaryFilter::make('is_featured'),

                TernaryFilter::make('is_top_pick'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('published_at', 'desc');
    }
}
