<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use Filament\Widgets\ChartWidget;

class PublishingTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Publishing trend';

    protected ?string $description = 'Published posts and views generated during the last six months.';

    protected string $color = 'primary';

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $monthsAgo) => now()->startOfMonth()->subMonths($monthsAgo));

        return [
            'datasets' => [
                [
                    'label' => 'Published posts',
                    'data' => $months->map(fn ($month) => (clone $this->postsQuery())
                        ->published()
                        ->whereBetween('published_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                        ->count())->all(),
                    'borderColor' => '#ba4908',
                    'backgroundColor' => 'rgba(186, 73, 8, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Views',
                    'data' => $months->map(fn ($month) => (clone $this->postsQuery())
                        ->published()
                        ->whereBetween('published_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                        ->sum('views'))->all(),
                    'borderColor' => '#1F3A5F',
                    'backgroundColor' => 'rgba(31, 58, 95, 0.1)',
                    'tension' => 0.35,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $months->map(fn ($month) => $month->format('M Y'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false]],
            ],
        ];
    }

    protected function postsQuery()
    {
        return Post::query()->when(auth()->user()?->role === 'author', fn ($query) => $query->where('user_id', auth()->id()));
    }
}
