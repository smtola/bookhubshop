<?php

namespace App\Filament\Resources\SaleOfflineResource\Pages;

use App\Filament\Resources\SaleOfflineResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSaleOfflines extends ListRecords
{
    protected static string $resource = SaleOfflineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
