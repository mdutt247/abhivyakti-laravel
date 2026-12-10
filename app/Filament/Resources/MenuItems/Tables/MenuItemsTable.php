<?php

namespace App\Filament\Resources\MenuItems\Tables;

use App\Models\MenuItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->searchable()->sortable(),
                TextColumn::make('location')
                    ->formatStateUsing(fn (string $state) => MenuItem::LOCATIONS[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'primary' => 'primary',
                        'header' => 'info',
                        'footer_about' => 'success',
                        'footer_policy' => 'warning',
                        'footer_legal' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('link_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'home' => 'primary',
                        'category' => 'success',
                        'page' => 'info',
                        'post_type' => 'warning',
                        'authors' => 'danger',
                        'url' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('parent.label')->label('Parent')->placeholder('Top level'),
                TextColumn::make('sort_order')->sortable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('location')->options(MenuItem::LOCATIONS),
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }
}
