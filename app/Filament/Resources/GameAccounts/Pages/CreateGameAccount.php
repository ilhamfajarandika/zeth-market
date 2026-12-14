<?php

namespace App\Filament\Resources\GameAccounts\Pages;

use App\Filament\Resources\GameAccounts\GameAccountResource;
use App\Filament\Resources\GameAccounts\Schemas\GameAccountForm;
use Filament\Resources\Pages\CreateRecord;

class CreateGameAccount extends CreateRecord
{
    protected static string $resource = GameAccountResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return GameAccountForm::mergeImages($data);
    }
}
