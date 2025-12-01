<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleOfflineResource\Pages;
use App\Filament\Resources\SaleOfflineResource\RelationManagers;
use App\Models\SaleOffline;
use App\Traits\HasPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SaleOfflineResource extends Resource
{
    use HasPermissions;

    // Check if user can view the resource
    public static function canViewAny(): bool
    {
        return self::userCanAny(["manage_store"]) || self::userIsAdmin();
    }

    protected static ?string $model = SaleOffline::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationLabel = 'Sale Offline';
    protected static ?string $navigationGroup = 'Orders';

    public static function form(\Filament\Forms\Form $form): \Filament\Forms\Form{
        return $form->schema([
            Forms\Components\TextInput::make('reference'),
            Forms\Components\TextInput::make('subtotal'),
            Forms\Components\TextInput::make('discount'),
            Forms\Components\TextInput::make('tax'),
            Forms\Components\TextInput::make('total_amount'),
            Forms\Components\TextInput::make('payment_method'),
            Forms\Components\TextInput::make('sale_date'),
            Forms\Components\TextInput::make('remark'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference')
                    ->sortable()
                    ->searchable()
                    ->label('Reference/Transection'),
                Tables\Columns\TextColumn::make('subtotal')->money('KHR', true),
                Tables\Columns\TextColumn::make('discount')->formatStateUsing(fn ($state) => $state . '%'),
                Tables\Columns\TextColumn::make('tax')->money('KHR', true),
                Tables\Columns\TextColumn::make('total_amount')->money('KHR', true),
                Tables\Columns\TextColumn::make('payment_method')
                    ->searchable()
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'ABA' => 'info',
                        'ACLEDA' => 'success',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('sale_date')->date(),
                Tables\Columns\TextColumn::make('remark')
                    ->label('Remark')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->remark),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->filters([
                Tables\Filters\Filter::make('sale_date')
                ->form([
                    Forms\Components\DatePicker::make('sale_date'),
                ])
                ->query(function ($query, array $data) {
                    return $query   
                        ->when($data['sale_date'], function($q, $date) {
                            return $q->whereDate('sale_date', $date);
                        });
                })
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->visible(fn (): bool => self::userCanAny(["manage_store"]) || self::userIsAdmin()),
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
            'index' => Pages\ListSaleOfflines::route('/'),
            'view' => Pages\ViewSaleOfflines::route('/{record}'),
        ];
    }
}
