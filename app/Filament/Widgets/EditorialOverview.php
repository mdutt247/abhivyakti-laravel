<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Post;
use App\Models\Subscriber;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EditorialOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Editorial overview';

    protected ?string $description = 'Publication workload and audience health at a glance.';

    protected function getStats(): array
    {
        $query = $this->postsQuery();
        $published = (clone $query)->published()->count();
        $drafts = (clone $query)->where('status', 'draft')->count();
        $scheduled = (clone $query)->where('status', 'scheduled')->where('published_at', '>', now())->count();
        $views = (clone $query)->sum('views');

        $stats = [
            Stat::make('Published posts', number_format($published))
                ->description((clone $query)->published()->where('published_at', '>=', now()->subDays(30))->count() . ' published in the last 30 days')
                ->descriptionIcon(Heroicon::OutlinedDocumentCheck)
                ->color('success')
                ->chart($this->publishedTrend())
                ->url(PostResource::getUrl('index', ['tableFilters[status][value]' => 'published'])),
            Stat::make('Drafts awaiting work', number_format($drafts))
                ->description($scheduled . ' posts scheduled')
                ->descriptionIcon(Heroicon::OutlinedPencilSquare)
                ->color($drafts > 0 ? 'warning' : 'success')
                ->url(PostResource::getUrl('index', ['tableFilters[status][value]' => 'draft'])),
            Stat::make('Total post views', number_format($views))
                ->description(number_format((clone $query)->published()->avg('views') ?: 0, 1) . ' average views per published post')
                ->descriptionIcon(Heroicon::OutlinedEye)
                ->color('info'),
        ];

        if (auth()->user()?->role !== 'author') {
            $stats[] = Stat::make('Active subscribers', number_format(Subscriber::query()->where('is_active', true)->count()))
                ->description(Subscriber::query()->where('subscribed_at', '>=', now()->subDays(30))->count() . ' joined in the last 30 days')
                ->descriptionIcon(Heroicon::OutlinedEnvelope)
                ->color('primary')
                ->url(SubscriberResource::getUrl('index'));
        }

        return $stats;
    }

    protected function postsQuery()
    {
        return Post::query()->when(
            auth()->user()?->role === 'author',
            fn ($query) => $query->where('user_id', auth()->id())
        );
    }

    protected function publishedTrend(): array
    {
        return collect(range(6, 0))
            ->map(fn (int $daysAgo) => (clone $this->postsQuery())
                ->published()
                ->whereDate('published_at', now()->subDays($daysAgo)->toDateString())
                ->count())
            ->all();
    }
}
