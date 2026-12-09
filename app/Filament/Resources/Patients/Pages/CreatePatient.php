<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use App\Support\PatientContact;
use Filament\Resources\Pages\CreateRecord;

class CreatePatient extends CreateRecord
{
    protected static string $resource = PatientResource::class;

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [
            backActionResource(static::$resource::getUrl('index')),
        ];
    }
    protected function afterCreate(): void
    {
        $this->record->assignRole('patient');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return PatientContact::normalize($data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('messages.flash.patient_create');
    }
}
