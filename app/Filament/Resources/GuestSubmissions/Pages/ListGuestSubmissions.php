<?php

namespace App\Filament\Resources\GuestSubmissions\Pages;

use App\Filament\Resources\GuestSubmissions\GuestSubmissionResource;
use Filament\Resources\Pages\ListRecords;

class ListGuestSubmissions extends ListRecords
{
    protected static string $resource = GuestSubmissionResource::class;
}
