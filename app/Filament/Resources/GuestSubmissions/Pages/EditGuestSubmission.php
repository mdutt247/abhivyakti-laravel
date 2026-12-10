<?php

namespace App\Filament\Resources\GuestSubmissions\Pages;

use App\Filament\Resources\GuestSubmissions\GuestSubmissionResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditGuestSubmission extends EditRecord
{
    protected static string $resource = GuestSubmissionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_draft')
                ->label('Approve and create draft')
                ->icon('heroicon-o-document-plus')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => ! $this->record->post_id)
                ->action(function (): void {
                    $post = $this->record->createDraft(auth()->id());
                    Notification::make()->success()->title('Draft post created')->send();
                    $this->redirect(route('filament.admin.resources.posts.edit', ['record' => $post]));
                }),
            DeleteAction::make(),
        ];
    }
}
