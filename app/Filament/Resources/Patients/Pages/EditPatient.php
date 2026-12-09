<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use Filament\Resources\Pages\EditRecord;
use libphonenumber\PhoneNumberUtil;
use App\Support\PatientContact;

class EditPatient extends EditRecord
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            backActionResource(static::$resource::getUrl('index')),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PatientContact::normalize($data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('messages.flash.patient_update');
    }
}
