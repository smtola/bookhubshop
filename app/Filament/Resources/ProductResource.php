<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use App\Models\ProductSet;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Traits\HasPermissions;
use Filament\Forms\Components\Repeater;

class ProductResource extends Resource
{
    use HasPermissions;

    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Products';
    protected static ?string $navigationGroup = 'Inventory';

      // Check if user can view the resource
      public static function canViewAny(): bool
      {
          return self::userCanAny(["view_reports"]) || self::userIsAdmin();
      }
  
      // Check if user can create records
      public static function canCreate(): bool
      {
          return self::userCanAny(["view_reports"]) || self::userIsAdmin();
      }
  
      // Check if user can edit records
      public static function canEdit($record): bool
      {
          return self::userCanAny(["view_reports"]) || self::userIsAdmin();
      }
  
      // Check if user can delete records
      public static function canDelete($record): bool
      {
          return self::userCanAny(["view_reports"]) || self::userIsAdmin();
      }
  

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\FileUpload::make('image_url')
            ->disk('s3')
            ->directory('products')
            ->visibility('public')
            ->image()
            ->imageEditor()
            ->downloadable()
            ->openable()
            ->maxSize(5120)
            ->helperText('Upload product image (max 5MB)'),
            
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('barcode')
                ->label('Barcode')
                ->unique(ignoreRecord: true)
                ->helperText('Enter product barcode for scanning')
                ->required(),
            Forms\Components\Select::make('category_id')
                ->relationship('category', 'name')
                ->required(),
            Forms\Components\Select::make('supplier_id')
                ->relationship('supplier', 'name')
                ->required(),
            Forms\Components\TextInput::make('unit_price')->numeric()->required(),
            Forms\Components\TextInput::make('cost_price')->numeric(),
            Forms\Components\TextInput::make('discount')->numeric(),
            Forms\Components\TextInput::make('quantity_available')
                ->label('Stock Available')
                ->numeric()
                ->required()
                ->default(0)
                ->hidden(fn (Forms\Get $get) => $get('sale_type') === 'set')
                ->helperText('This will create a stock movement when saved'),
            Forms\Components\Select::make('sale_type')
                ->label('Sale Type')
                ->options([
                    'individual' => 'Individual (One by One)',
                    'set' => 'Set',
                ])
                ->default('individual')
                ->required()
                ->helperText('How this product should be sold'),
            Forms\Components\Placeholder::make('items_per_set')
                ->label('Total Items Per Set')
                ->content(function ($record, $get) {
                    if (is_callable($get) ? $get('sale_type') === 'set' : (data_get($record, 'sale_type') ?? 'individual') === 'set') {
                        // For new records, show message
                        if (!$record || !$record->exists) {
                            return 'Save to see count (add products below)';
                        }
                        
                        // For existing records, calculate from database
                        $totalItems = 0;
                        if ($record) {
                            foreach ($record->setItems as $item) {
                                $totalItems += (int) $item->quantity;
                            }
                        }
                        
                        return $totalItems > 0 ? $totalItems : '0 (add products below)';
                    }
                    return 'N/A';
                })
                ->visible(fn ($get) => is_callable($get) ? $get('sale_type') === 'set' : true),
            Repeater::make('productSets')
                ->label('Linked Products (For Sets)')
                ->relationship('setItems')
                ->schema([
                    Forms\Components\Select::make('item_product_id')
                        ->label('Product')
                        ->relationship('itemProduct', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('quantity')
                        ->label('Quantity per Set')
                        ->numeric()
                        ->default(1)
                        ->required()
                        ->helperText('How many of this product in one set'),
                ])
                ->visible(fn (Forms\Get $get) => $get('sale_type') === 'set')
                ->helperText('Add individual products that make up this set. When set is sold, stock will be deducted from these products.'),
            Forms\Components\Textarea::make('descriptions')
                ->label('Descriptions')
                ->rows(3)
                ->maxLength(255)
                ->helperText('Enter a description for the product'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with('setItems.itemProduct');
            })
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('Image')
                    ->circular()
                    ->size(50),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('barcode')
                    ->label('Barcode')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('unit_price')
                    ->money('KHR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('discount')
                    ->numeric(),
                Tables\Columns\TextColumn::make('quantity_available')
                    ->label('Stock')
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(function ($state, $record) {
                        // For set products, calculate total stock of all items
                        if (($record->sale_type ?? 'individual') === 'set') {
                            $itemProducts = $record->getItemProducts();
                            
                            if ($itemProducts->isEmpty()) {
                                return '0';
                            }
                            
                            // Calculate total stock of all items in the set
                            $totalStock = 0;
                            foreach ($itemProducts as $item) {
                                if ($item['product']) {
                                    $totalStock += (int) ($item['product']->quantity_available ?? 0);
                                }
                            }
                            
                            return number_format($totalStock);
                        }
                        
                        // For individual products, show as normal
                        return number_format($state);
                    })
                    ->color(function ($state, $record): string {
                        if (($record->sale_type ?? 'individual') === 'set') {
                            // For sets, parse the state to get number
                            $num = (int) filter_var($state, FILTER_SANITIZE_NUMBER_INT);
                            return match (true) {
                                $num <= 0 => 'danger',
                                $num <= 10 => 'warning',
                                default => 'success',
                            };
                        }
                        
                        // For individual products
                        return match (true) {
                            $state <= 0 => 'danger',
                            $state <= 10 => 'warning',
                            default => 'success',
                        };
                    }),
                Tables\Columns\TextColumn::make('sale_type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ?? 'individual')
                    ->color(fn (string $state): string => match ($state) {
                        'individual' => 'info',
                        'set' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('items_per_set')
                    ->label('Items/Set')
                    ->default('N/A')
                    ->visible(fn ($record) => ($record->sale_type ?? 'individual') === 'set'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
                Tables\Filters\SelectFilter::make('supplier')
                    ->relationship('supplier', 'name'),
                Tables\Filters\SelectFilter::make('sale_type')
                    ->options([
                        'individual' => 'Individual',
                        'set' => 'Set',
                    ])
                    ->label('Sale Type'),
                Tables\Filters\Filter::make('low_stock')
                    ->query(fn ($query) => $query->where('quantity_available', '<=', 10))
                    ->label('Low Stock'),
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
                    ->visible(fn (): bool => self::userCanAny(["view_reports"]) || self::userIsAdmin()),
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports"]) || self::userIsAdmin()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => self::userCanAny(["view_reports"]) || self::userIsAdmin()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => self::userCanAny(["view_reports"]) || self::userIsAdmin()),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}