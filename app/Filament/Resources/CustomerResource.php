<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Traits\HasPermissions;

class CustomerResource extends Resource
{
    use HasPermissions;

      // Check if user can view the resource
      public static function canViewAny(): bool
      {
          return self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin();
      }
  
      // Check if user can create records
      public static function canCreate(): bool
      {
          return self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin();
      }
  
      // Check if user can edit records
      public static function canEdit($record): bool
      {
          return self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin();
      }
  
      // Check if user can delete records
      public static function canDelete($record): bool
      {
          return self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin();
      }
  
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Customers';
    protected static ?string $navigationGroup = 'Business Partners';

    public static function form(\Filament\Forms\Form $form): \Filament\Forms\Form{
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('sender_phone')->label('Sender Phone'),
                Forms\Components\TextInput::make('customer_phone')->label('Customer Phone'),
                Forms\Components\Textarea::make('logistic')->label('Logistic'),
                Forms\Components\Textarea::make('location')->label('Location'),
            ]);
    }

    public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table{
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('sender_phone')->label('Sender Phone')->searchable(),
                Tables\Columns\TextColumn::make('customer_phone')->label('Customer Phone')->searchable(),
                Tables\Columns\TextColumn::make('logistic')->label('Logistic')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->filters([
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
                    ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin()),
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => self::userCanAny(["view_reports","manage_sale"]) || self::userIsAdmin()),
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
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
