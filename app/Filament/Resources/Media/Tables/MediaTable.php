<?php

namespace App\Filament\Resources\Media\Tables;

use App\Models\Media;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('file_path')
                    ->disk('public')
                    ->visibility('public')
                    ->label('Preview')
                    ->square(),

                TextColumn::make('file_name')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                TextColumn::make('media_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'image' => 'success',
                        'video' => 'warning',
                        'document' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('user.name')
                    ->label('Uploaded By')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Unknown')
                    ->toggleable(),

                TextColumn::make('alt_text')
                    ->label('Alt Text')
                    ->limit(35)
                    ->placeholder('Missing')
                    ->toggleable(),

                TextColumn::make('attachment_labels')
                    ->label('Attached to')
                    ->state(fn (Media $record): array => $record->attachmentLabels())
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('Not attached - safe to delete')
                    ->wrap(),

                TextColumn::make('file_size')
                    ->label('Size')
                    ->formatStateUsing(fn ($state) => $state
                            ? number_format($state / 1024, 2).' KB'
                            : '-'
                    )
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('mime_type')
                    ->label('MIME Type')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable(),
                // ImageColumn::make('file_path')
                //     ->disk('public')
                //     ->visibility('public')
                //     ->label('Preview')
                //     ->square(),

                // TextColumn::make('file_name')
                //     ->searchable()
                //     ->sortable()
                //     ->limit(30),

                // TextColumn::make('media_type')
                //     ->badge()
                //     ->color(fn(string $state): string => match ($state) {
                //         'image' => 'success',
                //         'video' => 'warning',
                //         'document' => 'danger',
                //         default => 'gray',
                //     }),

                // TextColumn::make('alt_text')
                //     ->limit(30),

                // TextColumn::make('created_at')
                // ->dateTime('d M Y')
                // ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->label('Delete unused')
                    ->visible(fn (Media $record): bool => ! $record->isAttached())
                    ->modalDescription('This permanently removes the original file and its generated thumbnail.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Delete unused media')
                        ->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
