<?php

namespace App\Filament\Resources\GameAccounts\Pages;

use App\Filament\Resources\GameAccounts\GameAccountResource;
use App\Filament\Resources\GameAccounts\Schemas\GameAccountForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGameAccount extends EditRecord
{
    protected static string $resource = GameAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return GameAccountForm::splitImages($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return GameAccountForm::mergeImages($data);
    }
}
