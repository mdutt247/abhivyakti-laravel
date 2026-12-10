<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class CategoryPerformance extends TableWidget
{
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = ['md' => 1, 'xl' => 1];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Category performance')
            ->description('Published inventory and readership by policy area.')
            ->query(Category::query()
                ->withCount(['posts as published_posts_count' => fn (Builder $query) => $query
                    ->published()
                    ->when(auth()->user()?->role === 'author', fn ($query) => $query->where('user_id', auth()->id()))])
                ->withSum(['posts as total_views' => fn (Builder $query) => $query
                    ->published()
                    ->when(auth()->user()?->role === 'author', fn ($query) => $query->where('user_id', auth()->id()))], 'views')
                ->orderByDesc('total_views'))
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('published_posts_count')->label('Posts')->numeric(),
                TextColumn::make('total_views')->label('Views')->numeric()->default(0),
            ])
            ->paginated([5]);
    }
}
