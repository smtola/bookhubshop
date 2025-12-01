<?php

namespace App\Filament\Resources\SaleOfflineResource\Pages;

use App\Filament\Resources\SaleOfflineResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSaleOffline extends EditRecord
{
    protected static string $resource = SaleOfflineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
