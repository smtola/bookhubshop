<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class ProductPreview extends BaseWidget
{
    protected static ?string $heading = 'Product Preview';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'lg' => 2,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->with(['category', 'supplier'])
                    ->latest('updated_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('')
                    ->square()
                    ->size(36)
                    ->circular(false)
                    ->visible(fn ($record) => !empty($record->image_url)),

                Tables\Columns\TextColumn::make('name')
                    ->label('Product')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('quantity_available')
                    ->label('Qty')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('unit_price')
                    ->label('Price')
                    ->money('USD')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->url(fn (Product $record): string => route('filament.admin.resources.products.edit', ['record' => $record]))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->paginated(false);
    }
}


