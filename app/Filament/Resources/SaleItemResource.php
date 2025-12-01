<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleItemResource\Pages;
use App\Filament\Resources\SaleItemResource\RelationManagers;
use App\Models\SaleItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Traits\HasPermissions;

class SaleItemResource extends Resource
{
    use HasPermissions;

     // Check if user can view the resource
     public static function canViewAny(): bool
     {
         return self::userCanAny(["view_reports","manage_sale", 'manage_store']) || self::userIsAdmin();
     }
 
     // Check if user can create records
     public static function canCreate(): bool
     {
         return self::userCanAny(["view_reports","manage_sale", 'manage_store']) || self::userIsAdmin();
     }
 
     // Check if user can edit records
     public static function canEdit($record): bool
     {
         return self::userCanAny(["view_reports","manage_sale", 'manage_store']) || self::userIsAdmin();
     }
 
     // Check if user can delete records
     public static function canDelete($record): bool
     {
         return self::userCanAny(["view_reports","manage_sale", 'manage_store']) || self::userIsAdmin();
     }
 
    protected static ?string $model = SaleItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'Sale Items';
    protected static ?string $navigationGroup = 'Orders';
    public static function form(\Filament\Forms\Form $form): \Filament\Forms\Form{
        return $form->schema([
            Forms\Components\Select::make('sale_id')->relationship('sale', 'reference'),
            Forms\Components\Select::make('product_id')->relationship('product', 'name'),
            Forms\Components\Select::make('sale_offline_id')->relationship('sale_offline', 'reference'),
            Forms\Components\Select::make('invoice_id')->relationship('invoice', 'invoice_number'),
            Forms\Components\TextInput::make('quantity')
                ->numeric()
                ->required()
                ->live()
                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                    // Auto-calculate subtotal when quantity changes
                    $quantity = (float) ($state ?? 0);
                    $sellingPrice = (float) ($get('selling_price') ?? 0);
                    $subtotal = $quantity * $sellingPrice;
                    $set('subtotal', round($subtotal, 2));
                }),
            Forms\Components\TextInput::make('selling_price')
                ->numeric()
                ->required()
                ->live()
                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                    // Auto-calculate subtotal when selling_price changes
                    $quantity = (float) ($get('quantity') ?? 0);
                    $sellingPrice = (float) ($state ?? 0);
                    $subtotal = $quantity * $sellingPrice;
                    $set('subtotal', round($subtotal, 2));
                }),
            Forms\Components\TextInput::make('subtotal')
                ->numeric()
                ->required()
                ->disabled()
                ->dehydrated(),
        ]);
    }

    public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table{
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sale.reference')
                ->searchable()
                ->label('Sale')
                ->formatStateUsing(function ($state, $record) {
                    return $record->sale_id
                        ? $state
                        : "(No Sale Reference)";
                })
                ->url(fn ($record) =>
                    $record->sale_id
                        ? route('filament.admin.resources.sales.view', ['record' => $record->sale_id])
                        : null
                )
                ->openUrlInNewTab()
                ->color(fn ($record) => $record->sale_id ? 'primary' : 'gray'),

                Tables\Columns\TextColumn::make('sale_offline.reference')
                ->searchable()
                ->label('Store')
                ->formatStateUsing(function ($state, $record) {
                    return $record->sale_offline_id
                        ? $state
                        : " (No Store Reference)";
                })
                ->url(fn ($record) =>
                    $record->sale_offline_id
                        ? route('filament.admin.resources.sale-offlines.view', ['record' => $record->sale_offline_id])
                        : null
                )
                ->openUrlInNewTab()
                ->color(fn ($record) => $record->sale_offline_id ? 'primary' : 'gray'),


                Tables\Columns\TextColumn::make('invoice.invoice_number')
                    ->searchable()
                    ->label('Invoice')
                    ->formatStateUsing(function ($state, $record) {
                        return $record->invoice_id
                            ? $state
                            : "(No Invoice)";
                    })
                    ->url(fn ($record) =>
                        $record->invoice_id
                            ? route('filament.admin.resources.invoices.view', ['record' => $record->invoice_id])
                            : null
                    )
                    ->openUrlInNewTab()
                    ->color(fn ($record) => $record->invoice_id ? 'primary' : 'gray'),

                Tables\Columns\TextColumn::make('product.name')
                ->label('Product')
                ->searchable(),
                Tables\Columns\TextColumn::make('quantity'),
                Tables\Columns\TextColumn::make('selling_price')->money('KHR', true),
                Tables\Columns\TextColumn::make('subtotal')->money('KHR', true),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product')
                    ->relationship('product', 'name'),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_at'),
                ])
                ->query(function ($query, array $data) {
                    return $query   
                        ->when($data['created_at'], function($q, $date) {
                            return $q->whereDate('created_at', $date);
                        });
                }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale","manage_store"]) || self::userIsAdmin()),
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale","manage_store"]) || self::userIsAdmin()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale","manage_store"]) || self::userIsAdmin()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale","manage_store"]) || self::userIsAdmin()),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSaleItems::route('/'),
            'create' => Pages\CreateSaleItem::route('/create'),
            'edit' => Pages\EditSaleItem::route('/{record}/edit'),
        ];
    }
}
