<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['file_path'])) {

            $data['mime_type'] = Storage::disk('public')
                ->mimeType($data['file_path']);

            $data['file_size'] = Storage::disk('public')
                ->size($data['file_path']);

        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Delete unused media')
                ->visible(fn (): bool => ! $this->record->isAttached())
                ->modalDescription('This permanently removes the original file and its generated thumbnail.'),
        ];
    }
}
