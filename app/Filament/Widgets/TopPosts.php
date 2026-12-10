<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopPosts extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = ['md' => 2, 'xl' => 2];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top performing posts')
            ->description('Published posts ranked by total views.')
            ->query(Post::query()
                ->published()
                ->when(auth()->user()?->role === 'author', fn ($query) => $query->where('user_id', auth()->id()))
                ->with('user')
                ->orderByDesc('views'))
            ->columns([
                TextColumn::make('title')->limit(55)->weight('bold')->searchable(),
                TextColumn::make('user.name')->label('Author')->visible(fn () => auth()->user()?->role !== 'author'),
                TextColumn::make('views')->numeric()->sortable(),
                TextColumn::make('published_at')->date('d M Y'),
            ])
            ->recordActions([
                EditAction::make()->url(fn (Post $record) => PostResource::getUrl('edit', ['record' => $record])),
            ])
            ->paginated([5]);
    }
}
