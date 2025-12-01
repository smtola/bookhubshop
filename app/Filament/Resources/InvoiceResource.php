<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Resources\InvoiceResource\RelationManagers;
use App\Models\Invoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Traits\HasPermissions;
class InvoiceResource extends Resource
{

    use HasPermissions;

    // Check if user can view the resource
    public static function canViewAny(): bool
    {
        return self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin();
    }

    protected static ?string $model = Invoice::class;
    protected static ?string $navigationIcon = 'hugeicons-invoice';
    protected static ?string $navigationLabel = 'Invoices';
    protected static ?string $navigationGroup = 'Orders';

    public static function form(\Filament\Forms\Form $form): \Filament\Forms\Form{
        return $form->schema([
            Forms\Components\TextInput::make('invoice_number'),
            Forms\Components\TextInput::make('customer_name'),
            Forms\Components\TextInput::make('customer_phone'),
            Forms\Components\TextInput::make('subtotal'),
            Forms\Components\TextInput::make('discount'),
            Forms\Components\TextInput::make('tax'),
            Forms\Components\TextInput::make('total_amount'),
            Forms\Components\TextInput::make('payment_method'),
            Forms\Components\TextInput::make('payment_status'),
            Forms\Components\TextInput::make('invoice_date'),
            Forms\Components\TextInput::make('paid_at'),
            Forms\Components\TextInput::make('note'),
        ]);
    }
    
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->sortable()
                    ->searchable()
                    ->label('Reference/Transection'),
                Tables\Columns\TextColumn::make('customer_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subtotal')->money('KHR', true),
                Tables\Columns\TextColumn::make('discount')->formatStateUsing(fn ($state) => $state . '%'),
                Tables\Columns\TextColumn::make('tax')->formatStateUsing(fn ($state) => $state . '%'),
                Tables\Columns\TextColumn::make('total_amount')->money('KHR', true),
                Tables\Columns\TextColumn::make('payment_method')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'KHQR' => 'info',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('payment_status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'PAID' => 'success',
                        'UNPAID' => 'info',
                        'FAILED' => 'danger',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('invoice_date')->date(),
                Tables\Columns\TextColumn::make('paid_at')->date(),
                Tables\Columns\TextColumn::make('note')
                    ->label('Note')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->remark),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->filters([
                Tables\Filters\Filter::make('paid_at')
                ->form([
                    Forms\Components\DatePicker::make('paid_at'),
                ])
                ->query(function ($query, array $data) {
                    return $query   
                        ->when($data['paid_at'], function($q, $date) {
                            return $q->whereDate('paid_at', $date);
                        });
                })
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                ->visible(fn (): bool => self::userCanAny(["manage_store"]) || self::userIsAdmin())            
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
            'index' => Pages\ListInvoices::route('/'),
            'view' => Pages\ViewInvoice::route('/{record}'),
        ];
    }
}
