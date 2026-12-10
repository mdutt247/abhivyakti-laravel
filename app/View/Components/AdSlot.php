<?php

namespace App\View\Components;

use App\Models\Advertisement;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AdSlot extends Component
{
    public function __construct(public string $placement)
    {
    }

    public function render(): View
    {
        return view('components.ad-slot', [
            'advertisements' => Advertisement::query()
                ->currentlyVisible()
                ->where('placement', $this->placement)
                ->with('media')
                ->orderBy('sort_order')
                ->get(),
        ]);
    }
}
