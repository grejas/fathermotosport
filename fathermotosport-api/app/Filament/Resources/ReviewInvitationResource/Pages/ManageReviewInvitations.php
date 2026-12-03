<?php

namespace App\Filament\Resources\ReviewInvitationResource\Pages;

use App\Filament\Resources\ReviewInvitationResource;
use App\Models\ReviewInvitation;
use Filament\Actions;
use Filament\Notifications\Actions\Action as AccionAviso;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageReviewInvitations extends ManageRecords
{
    protected static string $resource = ReviewInvitationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nuevo pedido de reseña')
                ->modalHeading('Pedir reseña por WhatsApp')
                ->createAnother(false)
                ->mutateFormDataUsing(fn (array $data) => [...$data, 'created_by' => auth()->id()])
                ->successNotification(null)
                // Al crearlo, el aviso trae el botón para abrir WhatsApp con el mensaje listo.
                ->after(fn (ReviewInvitation $record) => Notification::make()
                    ->title('Enlace listo para '.$record->primerNombre())
                    ->body('Toca "Abrir WhatsApp": el mensaje ya va escrito con su enlace.')
                    ->success()
                    ->persistent()
                    ->actions([
                        AccionAviso::make('whatsapp')->label('Abrir WhatsApp')->button()
                            ->url($record->enlaceWhatsapp(), shouldOpenInNewTab: true),
                    ])
                    ->send()),
        ];
    }
}
