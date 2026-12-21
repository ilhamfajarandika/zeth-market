<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Widgets\CustomerBuyerOverview;
use App\Filament\Resources\Users\Widgets\CustomerLeaderboard;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderWidgets(): array
    {
        return [CustomerBuyerOverview::class, CustomerLeaderboard::class];
    }
}
