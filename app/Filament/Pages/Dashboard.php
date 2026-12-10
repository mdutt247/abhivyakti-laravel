<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        return __('ui.admin_dashboard_heading');
    }

    public function getSubheading(): ?string
    {
        return __('ui.admin_dashboard_subheading');
    }
}
