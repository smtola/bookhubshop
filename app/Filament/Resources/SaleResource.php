<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Filament\Resources\SaleResource\RelationManagers;
use App\Models\Sale;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Traits\HasPermissions;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Mpdf\Mpdf;

class SaleResource extends Resource
{
    use HasPermissions;

    // Check if user can view the resource
    public static function canViewAny(): bool
    {
        return self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","read"]) || self::userIsAdmin();
    }

    // Check if user can create records
    public static function canCreate(): bool
    {
        return self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","create"]) || self::userIsAdmin();
    }

    // Check if user can edit records
    public static function canEdit($record): bool
    {
        return self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","update"]) || self::userIsAdmin();
    }

    // Check if user can delete records
    public static function canDelete($record): bool
    {
        return self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","delete"]) || self::userIsAdmin();
    }

    protected static ?string $model = Sale::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = 'Sales';
    protected static ?string $navigationGroup = 'Orders';

    public static function form(\Filament\Forms\Form $form): \Filament\Forms\Form{
        return $form->schema([
            Forms\Components\Select::make('customer_id')->relationship('customer', 'name')->required(),
            Forms\Components\Select::make('user_id')
                ->relationship('user', 'name')
                ->default(fn () => auth()->id())
                
                ->dehydrated()
                ->required(),
            Forms\Components\TextInput::make('reference'),
            Forms\Components\TextInput::make('subtotal')->numeric()->required(),
            Forms\Components\TextInput::make('discount')->numeric()->default(0),
            Forms\Components\TextInput::make('tax')->numeric()->default(0),
            Forms\Components\TextInput::make('total_amount')->numeric()->required(),
            Forms\Components\Select::make('status')
                ->options(['មិនទាន់បង់ប្រាក់' => 'មិនទាន់បង់ប្រាក់', 'បង់ប្រាក់រួច' => 'បង់ប្រាក់រួច', 'បរាជ័យ' => 'បរាជ័យ'])
                ->required(),
            Forms\Components\DatePicker::make('sale_date')->required(),
            Forms\Components\Textarea::make('customer_info'),
        ]);
    }

    public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table{
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('customer.name')->searchable(),
                Tables\Columns\TextColumn::make('user.name'),
                Tables\Columns\TextColumn::make('reference')
                    ->searchable()
                    ->label('Reference/Transection'),
                Tables\Columns\TextColumn::make('subtotal')->money('usd', true),
                Tables\Columns\TextColumn::make('discount')->money('usd', true),
                Tables\Columns\TextColumn::make('tax')->money('usd', true),
                Tables\Columns\TextColumn::make('total_amount')->money('usd', true),
                Tables\Columns\TextColumn::make('status')
                    ->searchable()
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'មិនទាន់បង់ប្រាក់' => 'info',
                        'បង់ប្រាក់រួច' => 'success',
                        'បរាជ័យ' => 'danger',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('sale_date')->date(),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('customer')
                    ->relationship('customer', 'name'),
                Tables\Filters\Filter::make('sale_date')
                    ->form([
                        Forms\Components\DatePicker::make('sale_date'),
                ])
                ->query(function ($query, array $data) {
                    return $query   
                        ->when($data['sale_date'], function($q, $date) {
                            return $q->whereDate('sale_date', $date);
                        });
                }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->visible(fn (): bool => self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","read"]) || self::userIsAdmin()),
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","update"]) || self::userIsAdmin()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","delete"]) || self::userIsAdmin()),
                Tables\Actions\Action::make('print_sticker')
                    ->label('Print Sticker')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->visible(fn (): bool => self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","read"]) || self::userIsAdmin())
                    ->form([
                        Forms\Components\TextInput::make('customer_name')
                            ->label('Customer Name')
                            ->readOnly()
                            ->required()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['customer_name'] ?? ($record->customer->name ?? '');
                            }),
                        Forms\Components\TextInput::make('sender_number')
                            ->label('Sender Number')
                            ->readOnly()
                            ->required()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['sender_phone'] ?? '';
                            }),
                        Forms\Components\TextInput::make('customer_phone')
                            ->label('Customer Phone Number')
                            ->readOnly()
                            ->required()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['customer_phone'] ?? ($record->customer->phone ?? '');
                            }),
                        Forms\Components\TextInput::make('logistic')
                            ->label('Logistic')
                            ->readOnly()
                            ->required()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['logistic'] ?? '';
                            }),
                        Forms\Components\TextInput::make('location')
                            ->label('Location')
                            ->readOnly()
                            ->required()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['location'] ?? '';
                            }),
                        Forms\Components\Textarea::make('products')
                            ->label('Products')
                            ->readOnly()
                            ->required()
                            ->default(fn ($record) => $record->items->map(function($item) {
                                return $item->product->name . ' x' . $item->quantity . ' - $' . number_format($item->subtotal, 2);
                            })->join("\n")),
                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total Amount')
                            ->readOnly()
                            ->required()
                            ->default(fn ($record) => '$' . number_format($record->total_amount, 2)),
                    ])
                    ->action(function (array $data, $record) {
                        return redirect()->route('print.sticker', [
                            'sale_id' => $record->id,
                            'customer_name' => $data['customer_name'],
                            'sender_number' => $data['sender_number'],
                            'customer_phone' => $data['customer_phone'],
                            'logistic' => $data['logistic'],
                            'location' => $data['location'],
                            'products' => $data['products'],
                            'total_amount' => $data['total_amount'],
                        ]);
                    }),

                    Tables\Actions\Action::make('send_telegram')
                    ->label('Send to Telegram')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (): bool => self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","read"]) || self::userIsAdmin())
                    ->form([
                        Forms\Components\CheckboxList::make('fields')
                            ->label('Select fields to include')
                            ->options([
                                'reference' => 'Reference',
                                'customer_name' => 'Customer Name',
                                'customer_phone' => 'Customer Phone',
                                'sender_number' => 'Sender Phone',
                                'logistic' => 'Logistic',
                                'location' => 'Location',
                                'products' => 'Products',
                                'total_amount' => 'Total Amount',
                                'status' => 'Status',
                                'sale_date' => 'Sale Date',
                            ])
                            ->columns(2)
                            ->required()
                            ->default(['reference','customer_name','customer_phone', 'sender_number', 'logistic','location', 'products','total_amount','status','sale_date']),
                        Forms\Components\TextInput::make('customer_name')
                        ->readOnly()
                            ->label('Customer Name')
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['customer_name'] ?? ($record->customer->name ?? '');
                            }),
                        Forms\Components\TextInput::make('sender_number')
                            ->label('Sender Phone')
                            ->readOnly()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['sender_phone'] ?? ($record->customer->sender_phone ?? '');
                            }),
                        Forms\Components\TextInput::make('customer_phone')
                            ->label('Customer Phone')
                            ->readOnly()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['customer_phone'] ?? ($record->customer->customer_phone ?? '');
                            }),
                        Forms\Components\TextInput::make('logistic')
                            ->label('Logistic')
                            ->readOnly()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['logistic'] ?? ($record->customer->logistic ?? '');
                            }),
                        Forms\Components\TextInput::make('location')
                            ->label('Location')
                            ->readOnly()
                            ->default(function ($record) {
                                $info = is_string($record->customer_info) ? json_decode($record->customer_info, true) : (array) ($record->customer_info ?? []);
                                return $info['location'] ?? ($record->customer->location ?? '');
                            }),
                        Forms\Components\Textarea::make('products')
                            ->label('Products (one per line)')
                            ->readOnly()
                            ->rows(4)
                            ->default(fn ($record) => $record->items->map(function($item) {
                                return $item->product->name . ' x' . $item->quantity . ' - $' . number_format($item->subtotal, 2);
                            })->join("\n")),
                        Forms\Components\TextInput::make('subtotal')
                            ->readOnly()
                            ->label('Subtotal')
                            ->default(fn ($record) => '$' . number_format((float) $record->subtotal, 2)),
                        Forms\Components\TextInput::make('discount')
                            ->readOnly()
                            ->label('Discount')
                            ->default(fn ($record) => '$' . number_format((float) $record->discount, 2)),
                        Forms\Components\TextInput::make('total_amount')
                            ->readOnly()
                            ->label('Total Amount')
                            ->default(fn ($record) => '$' . number_format((float) $record->total_amount, 2)),
                        Forms\Components\TextInput::make('status')
                            ->readOnly()
                            ->label('Status') 
                            ->default(fn ($record) =>  $record->status),
                        Forms\Components\TextInput::make('sale_date')
                            ->readOnly()
                            ->label('Sale Date') 
                            ->default(fn ($record) => $record ? \Carbon\Carbon::parse($record->sale_date)->format('d-m-Y') : now()->format('d-m-Y')),
                            ])
                    ->action(function (array $data, $record) {
                        $botToken = (string) (config('services.telegram.bot_token') ?? '');
                        $chatId = (string) (config('services.telegram.chat_id') ?? '');

                        if ($botToken === '' || $chatId === '') {
                            Notification::make()
                                ->title('Telegram not configured')
                                ->body('Please set TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID in .env')
                                ->danger()
                                ->send();
                            return;
                        }

                        $lines = [];
                        $lines[] = '🧾 <b>ព័ត៌មានលក់</b>';
                        $fields = collect($data['fields'] ?? []);

                        if ($fields->contains('reference')) {
                            $lines[] = '🔖 លេខយោង: ' . e($record->reference ?? ('#' . $record->id));
                        }
                        if ($fields->contains('customer_name')) {
                            $lines[] = '👤 ឈ្មោះអតិថិជន: ' . e((string) ($data['customer_name'] ?? ''));
                        }
                        if ($fields->contains('sender_number')) {
                            $lines[] = '📱 លេខអ្នកផ្ញើ: ' . e((string) ($data['sender_number'] ?? ''));
                        }
                        if ($fields->contains('customer_phone')) {
                            $lines[] = '📞 អ្នកទទួល: ' . e((string) ($data['customer_phone'] ?? ''));
                        }
                        if ($fields->contains('logistic')) {
                            $lines[] = '🚛 ក្រុមហ៊ុនបញ្ញើ: ' . e($info['logistic'] ?? ($record->customer->logistic ?? ''));
                        }
                        if ($fields->contains('location')) {
                            $lines[] = '📍 ទីតាំង: ' . e((string) ($data['location'] ?? ''));
                        }
                        if ($fields->contains('products')) {
                            $lines[] = '';
                            $lines[] = '📦 <b>សៀវភៅ</b>';
                            $productsText = (string) ($data['products'] ?? '');
                            foreach (preg_split("/(\r\n|\r|\n)/", $productsText) as $line) {
                                $trim = trim($line);
                                if ($trim !== '') {
                                    $lines[] = e($trim);
                                }
                            }
                        }
                        if ($fields->contains('total_amount')) {
                            $lines[] = '';
                            $lines[] = '💳 <b>ព័ត៌មានការទូទាត់</b>';
                            $lines[] = '💰 តម្លៃសរុប: $ ' . e((string) ($data['total_amount'] ?? ''));
                        }
                        if ($fields->contains('status')) {
                            $lines[] = '📊 ស្ថានភាព: ' . e((string) ($data['status'] ?? ''));
                        }
                        if ($fields->contains('sale_date')) {
                            $lines[] = '⏱️ ថ្ងៃលក់: ' . e(\Carbon\Carbon::parse($record->sale_date)->format('d-m-Y'));
                        }
                        $text = implode("\n", $lines);

                        try {
                            $resp = Http::asForm()->timeout(10)->post('https://api.telegram.org/bot' . $botToken . '/sendMessage', [
                                'chat_id' => $chatId,
                                'text' => $text,
                                'parse_mode' => 'HTML',
                            ]);
                            if ($resp->successful() && ($resp->json('ok') === true)) {
                                Notification::make()->title('Sent to Telegram')->body('The sale details were sent.')->success()->send();
                            } else {
                                $desc = $resp->json('description') ?? $resp->body();
                                Log::error('Telegram sendMessage បរាជ័យ', [
                                    'status' => $resp->status(),
                                    'body' => $resp->body(),
                                ]);
                                Notification::make()->title('Telegram error')->body('បរាជ័យ: ' . (string) $desc)->danger()->send();
                            }
                        } catch (\Throwable $e) {
                            Log::error('Telegram sendMessage exception', [ 'error' => $e->getMessage() ]);
                            Notification::make()->title('Telegram error')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => self::userCanAny([
                            "manage_users","manage_products","manage_purchases","view_reports",
                            "manage_settings","manage_inventory","manage_sales","manage_roles","delete"
                        ]) || self::userIsAdmin()),
            
                    ExportBulkAction::make()
                        ->exports([
                            ExcelExport::make()
                                ->withColumns([
                                    \pxlrbt\FilamentExcel\Columns\Column::make('id')->heading('ID'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('customer.name')->heading('Customer Name'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('user.name')->heading('User'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('reference')->heading('Reference'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('subtotal')->heading('Subtotal'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('discount')->heading('Discount'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('tax')->heading('Tax'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('total_amount')->heading('Total Amount'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('payment_method')->heading('Payment Method'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('status')->heading('Status'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('sale_date')->heading('Sale Date'),
                                    \pxlrbt\FilamentExcel\Columns\Column::make('created_at')->heading('Created At'),
                                ])
                        ])
                        ->visible(fn (): bool => self::userCanAny([
                            "manage_users","manage_products","manage_purchases","view_reports",
                            "manage_settings","manage_inventory","manage_sales","manage_roles","read"
                        ]) || self::userIsAdmin()),
            
                    Tables\Actions\BulkAction::make('export_pdf')
                        ->label('Export Selected to PDF')
                        ->icon('heroicon-o-document-arrow-down')
                        ->visible(fn (): bool => self::userCanAny([
                            "manage_users","manage_products","manage_purchases","view_reports",
                            "manage_settings","manage_inventory","manage_sales","manage_roles","read"
                        ]) || self::userIsAdmin())
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id');
                            $sales = Sale::with(['customer', 'user', 'items.product'])
                                ->whereIn('id', $ids)
                                ->get();
            
                            $html = view('exports.sales-pdf', compact('sales'))->render();
                                    // Create a new mPDF instance
                            $mpdf = new Mpdf([
                                'format' => 'A4',
                                'default_font' => 'NotoSansKhmer', // use your Khmer-compatible font
                            ]);
                    
                            // Write the HTML into the PDF
                            $mpdf->WriteHTML($html);
                    
                            // Output the file as a download
                            return response()->streamDownload(function () use ($mpdf) {
                                echo $mpdf->Output('', 'S'); // 'S' = return as string
                            }, 'sales-report-' . now()->format('Y-m-d') . '.pdf');
                        }),
            
                    Tables\Actions\BulkAction::make('print_multiple_stickers')
                        ->label('Print Stickers')
                        ->icon('heroicon-o-printer')
                        ->visible(fn (): bool => self::userCanAny([
                            "manage_users","manage_products","manage_purchases",
                            "view_reports","manage_settings","manage_inventory",
                            "manage_sales","manage_roles","read"
                        ]) || self::userIsAdmin())
                        ->requiresConfirmation()
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->toArray();
                            return redirect()->route('print.multiple.stickers', [
                                'sale_ids' => implode(',', $ids),
                            ]);
                        }),
            
                    Tables\Actions\BulkAction::make('send_telegram')
                        ->label('Send to Telegram')
                        
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->visible(fn (): bool => self::userCanAny([
                            "manage_users","manage_products","manage_purchases",
                            "view_reports","manage_settings","manage_inventory",
                            "manage_sales","manage_roles","read"
                        ]) || self::userIsAdmin())
                        ->form([
                            Forms\Components\CheckboxList::make('fields')
                                ->label('Select fields to include')
                                
                                ->options([
                                    'reference' => 'Reference',
                                    'customer_name' => 'Customer Name',
                                    'customer_phone' => 'Customer Phone',
                                    'sender_number' => 'Sender Phone',
                                    'logistic' => 'Logistic',
                                    'location' => 'Location',
                                    'products' => 'Products',
                                    'total_amount' => 'Total Amount',
                                    'status' => 'Status',
                                    'sale_date' => 'Sale Date',
                                ])
                                ->columns(2)
                                ->required()
                                ->default([
                                    'reference','customer_name','customer_phone', 'logistic',
                                    'sender_number','location','products','total_amount','status','sale_date'
                                ]),
                        ])
                        ->action(function (array $data, Collection $records) {
                            $botToken = (string) (config('services.telegram.bot_token') ?? '');
                            $chatId = (string) (config('services.telegram.chat_id') ?? '');
            
                            if ($botToken === '' || $chatId === '') {
                                Notification::make()
                                    ->title('Telegram not configured')
                                    ->body('Please set TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID in .env')
                                    ->danger()
                                    ->send();
                                return;
                            }
            
                            foreach ($records as $record) {
                                if (!$record) continue;
            
                                $info = is_string($record->customer_info)
                                    ? json_decode($record->customer_info, true)
                                    : (array) ($record->customer_info ?? []);
            
                                $lines = [];
                                $lines[] = '🧾 <b>ព័ត៌មានលក់</b>';
            
                                $fields = collect($data['fields'] ?? []);
            
                                if ($fields->contains('reference')) {
                                    $lines[] = '🔖 លេខយោង: ' . e($record->reference ?? ('#' . $record->id));
                                }
                                if ($fields->contains('customer_name')) {
                                    $lines[] = '👤 ឈ្មោះអតិថិជន: ' . e($info['customer_name'] ?? ($record->customer->name ?? ''));
                                }
                                if ($fields->contains('sender_number')) {
                                    $lines[] = '📱 លេខអ្នកផ្ញើ: ' . e($info['sender_phone'] ?? ($record->customer->sender_phone ?? ''));
                                }
                                if ($fields->contains('customer_phone')) {
                                    $lines[] = '📞 អ្នកទទួល: ' . e($info['customer_phone'] ?? ($record->customer->customer_phone ?? ''));
                                }
                                if ($fields->contains('logistic')) {
                                    $lines[] = '🚛 ក្រុមហ៊ុនបញ្ញើ: ' . e($info['logistic'] ?? ($record->customer->logistic ?? ''));
                                }
                                if ($fields->contains('location')) {
                                    $lines[] = '📍 ទីតាំង: ' . e($info['location'] ?? ($record->customer->location ?? ''));
                                }
                                if ($fields->contains('products')) {
                                    $lines[] = '';
                                    $lines[] = '📦 <b>សៀវភៅ</b>';
                                    foreach ($record->items as $item) {
                                        $lines[] = e($item->product->name . ' ×' . $item->quantity . ' - $' . number_format($item->subtotal, 2));
                                    }
                                }
                                if ($fields->contains('total_amount')) {
                                    $lines[] = '';
                                    $lines[] = '💳 <b>ព័ត៌មានការទូទាត់</b>';
                                    $lines[] = '💰 តម្លៃសរុប: $' . number_format($record->total_amount, 2);
                                }
                                if ($fields->contains('status')) {
                                    $lines[] = '📊 ស្ថានភាព: ' . e((string) $record->status);
                                }
                                $lines[] = '⏱️ ថ្ងៃលក់: ' . e(\Carbon\Carbon::parse($record->sale_date)->format('d-m-Y'));
            
                                $text = implode("\n", $lines);
            
                                try {
                                    $resp = Http::asForm()
                                        ->timeout(10)
                                        ->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                                            'chat_id' => $chatId,
                                            'text' => $text,
                                            'parse_mode' => 'HTML',
                                        ]);
            
                                    if ($resp->successful() && ($resp->json('ok') === true)) {
                                        Log::info('Telegram sent successfully for sale ID: ' . $record->id);
                                    } else {
                                        $desc = $resp->json('description') ?? $resp->body();
                                        Log::error('Telegram sendMessage failed', [
                                            'sale_id' => $record->id,
                                            'status' => $resp->status(),
                                            'body' => $resp->body(),
                                        ]);
                                    }
                                } catch (\Throwable $e) {
                                    Log::error('Telegram sendMessage exception', [
                                        'sale_id' => $record->id,
                                        'error' => $e->getMessage(),
                                    ]);
                                }
                            }
            
                            Notification::make()
                                ->title('Sent to Telegram')
                                ->body('All selected sales were sent successfully.')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            
            ->headerActions([
                ExportAction::make()
                    ->exports([
                        ExcelExport::make()
                            ->withColumns([
                                \pxlrbt\FilamentExcel\Columns\Column::make('id')->heading('ID'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('customer.name')->heading('Customer Name'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('user.name')->heading('User'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('reference')->heading('Reference'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('subtotal')->heading('Subtotal'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('discount')->heading('Discount'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('tax')->heading('Tax'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('total_amount')->heading('Total Amount'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('payment_method')->heading('Payment Method'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('status')->heading('Status'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('sale_date')->heading('Sale Date'),
                                \pxlrbt\FilamentExcel\Columns\Column::make('created_at')->heading('Created At'),
                            ])
                    ])
                    ->visible(fn (): bool => self::userCanAny(["manage_users","manage_products","manage_purchases","view_reports","manage_settings","manage_inventory","manage_sales","manage_roles","read"]) || self::userIsAdmin()),
                    
                    Tables\Actions\Action::make('export_pdf')
                        ->label('Export PDF')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('danger')
                        ->visible(fn (): bool => self::userCanAny([
                            "manage_users","manage_products","manage_purchases","view_reports",
                            "manage_settings","manage_inventory","manage_sales","manage_roles","read"
                        ]) || self::userIsAdmin())
                        ->action(function () {
                            $sales = \App\Models\Sale::with(['customer', 'user', 'items.product'])->get();
                    
                            // Render the Blade view into HTML
                            $html = view('exports.sales-pdf', compact('sales'))->render();
                    
                            // Create a new mPDF instance
                            $mpdf = new Mpdf([
                                'format' => 'A4',
                                'default_font' => 'NotoSansKhmer', // use your Khmer-compatible font
                            ]);
                    
                            // Write the HTML into the PDF
                            $mpdf->WriteHTML($html);
                    
                            // Output the file as a download
                            return response()->streamDownload(function () use ($mpdf) {
                                echo $mpdf->Output('', 'S'); // 'S' = return as string
                            }, 'sales-report-' . now()->format('Y-m-d') . '.pdf');
                        }),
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
            'index' => Pages\ListSales::route('/'),
            'create' => Pages\CreateSale::route('/create'),
            'edit' => Pages\EditSale::route('/{record}/edit'),
        ];
    }
}
