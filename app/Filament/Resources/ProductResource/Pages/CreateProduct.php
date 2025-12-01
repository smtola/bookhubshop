<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\StockMovement;
use Filament\Forms\Form;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Livewire\WithFileUploads;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    use WithFileUploads;

    protected function afterCreate(): void
    {
        $product = $this->record;
        
        // Auto-calculate items_per_set for set products
        if ($product->sale_type === 'set') {
            $setItems = $product->setItems;
            $totalItems = 0;
            
            foreach ($setItems as $item) {
                $totalItems += (int) $item->quantity;
            }
            
            $product->update(['items_per_set' => $totalItems]);
        }
        
        // Create stock movement for initial quantity if > 0
        if ($product->quantity_available > 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'type' => 'in',
                'quantity' => $product->quantity_available,
                'cost_price' => $product->cost_price ?? 0,
                'selling_price' => $product->unit_price,
                'movement_date' => now(),
                'note' => 'Initial stock - Product created'
            ]);
        }
    }
}
