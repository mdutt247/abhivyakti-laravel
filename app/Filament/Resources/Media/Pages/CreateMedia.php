<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] ??= auth()->id();

        $data['mime_type'] = Storage::disk('public')
            ->mimeType($data['file_path']);

        $data['file_size'] = Storage::disk('public')
            ->size($data['file_path']);

        if (empty($data['file_name'])) {

            $data['file_name'] = pathinfo(
                $data['file_path'],
                PATHINFO_FILENAME
            );
        }

        return $data;
    }
}
