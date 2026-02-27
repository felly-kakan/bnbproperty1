<?php

namespace App\Filament\Resources\Bookings\Tables;

use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('property.name')
                //     ->searchable()
                TextColumn::make('customer.full_name')
                    ->searchable(),
                TextColumn::make('stay_details') //fake name
                    ->label('Stay')
                    ->state(function ($record) {

                        $checkIn = Carbon::parse($record->check_in_date)->format('d M');
                        $checkOut = Carbon::parse($record->check_out_date)->format('d M');
                        $nights = $record->number_of_nights;

                        return "{$nights} Night(s) ({$checkIn} - {$checkOut})";
                    })
                    ->size('sm')
                    ->wrap()
                    ->sortable(),
                TextColumn::make('roomType.name')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('room.room_number')
                    ->label('Room')
                    ->searchable(),
                TextColumn::make('check_in_date')
                    ->label('Check-in')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('check_out_date')
                    ->label('Check-out')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('number_of_nights')
                    ->label('Nights')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price_per_night')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('base_amount')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount_type')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount_value')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('discount_amount')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deposit_type')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deposit_value')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deposit_amount')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('room_total')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('charges.item_name')
                    ->label('Charges')
                    ->listWithLineBreaks()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('financial_breakdown') // fake name
                    ->label('Amounts')
                    ->state(function ($record) {

                        // $charges = $record->charges;

                        $output = [];

                        if ($record->discount_amount > 0) {
                            $output[] = "Discount: -KES " . number_format($record->discount_amount, 2);
                        }

                        if ($record->deposit_amount > 0) {
                            $output[] = "Deposit: -KES " . number_format($record->deposit_amount, 2);
                        }

                        $output[] = "Room Total: KES " . number_format($record->room_total, 2);

                        // foreach ($charges as $charge) {
                        //     $output[] = $charge->item_name . ": KES " . number_format($charge->amount, 2);
                        // }
                        // Only show total charges instead of listing all charges
                        $totalCharges = $record->charges->sum('amount');

                        if ($totalCharges > 0) {
                            $output[] = "Charges: KES " . number_format($totalCharges, 0);
                        }

                        return implode("\n", $output);
                    })
                    ->size('sm')
                    ->lineClamp(3) // prevents large height
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('amount_paid')
                    ->label('Paid')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount_due')
                    ->label('Due')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('payment_status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                // add checkoutaction
                Action::make('checkout')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('success')
                    ->visible(fn($record) => $record->status === 'checked_in')
                    ->modalHeading('Confirm Checkout')
                    ->modalDescription(function ($record) {
                        $today = Carbon::today();
                        $planned = Carbon::parse($record->check_out_date);

                        if ($today->lt($planned)) {
                            return 'Guest is checking out earlier than planned.';
                        }

                        if ($today->gt($planned)) {
                            return 'Guest has overstayed. Stay will be extended to today.';
                        }

                        return 'Proceed with normal checkout?';
                    })
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        DB::transaction(function () use ($record) {
                            $today = Carbon::today();
                            $planned = Carbon::parse($record->check_out_date);

                            // handle early checkout
                            if ($today->lt($planned)) {
                                $record->update([
                                    'check_out_date' => $today,
                                ]);
                                // Recalculate nights & totals(discounts,room total, amount due)
                                $nights = Carbon::parse($record->check_in_date)
                                    ->diffInDays($today);
                                $record->update([
                                    'number_of_nights' => $nights,
                                    'base_amount' => $nights * $record->price_per_night,
                                ]);
                                // recalculate discounts,deposits,room total,amount due
                                $discountAmount = 0;
                                if ($record->discount_type === 'percentage') {
                                    $discountAmount = ($record->base_amount * $record->discount_value) / 100;
                                } elseif ($record->discount_type === 'fixed') {
                                    $discountAmount = $record->discount_value;
                                }

                                $depositAmount = 0;
                                if ($record->deposit_type === 'percentage') {
                                    $depositAmount = ($record->base_amount * $record->deposit_value) / 100;
                                } elseif ($record->deposit_type === 'fixed') {
                                    $depositAmount = $record->deposit_value;
                                }

                                $roomTotal = $record->base_amount - $discountAmount;

                                $record->update([
                                    'discount_amount' => $discountAmount,
                                    'deposit_amount' => $depositAmount,
                                    'room_total' => $roomTotal,
                                ]);
                            }
                            // handle overstay
                            if ($today->gt($planned)) {
                                // Check room availability for extra days
                                if (!$record->room->isAvailable(
                                    $planned,
                                    $today,
                                    $record->id
                                )) {
                                    Notification::make()
                                        ->title('Room not available for overstay.')
                                        ->danger()
                                        ->send();

                                    return;
                                }
                                $record->update([
                                    'check_out_date' => $today,
                                ]);

                                $nights = Carbon::parse($record->check_in_date)
                                    ->diffInDays($today);

                                $record->update([
                                    'number_of_nights' => $nights,
                                    'base_amount' => $record->price_per_night * $nights,
                                ]);
                                // recalculate discounts,deposits,room total,amount due
                                $discountAmount = 0;
                                if ($record->discount_type === 'percentage') {
                                    $discountAmount = ($record->base_amount * $record->discount_value) / 100;
                                } elseif ($record->discount_type === 'fixed') {
                                    $discountAmount = $record->discount_value;
                                }

                                $depositAmount = 0;
                                if ($record->deposit_type === 'percentage') {
                                    $depositAmount = ($record->base_amount * $record->deposit_value) / 100;
                                } elseif ($record->deposit_type === 'fixed') {
                                    $depositAmount = $record->deposit_value;
                                }

                                $roomTotal = $record->base_amount - $discountAmount;

                                $record->update([
                                    'discount_amount' => $discountAmount,
                                    'deposit_amount' => $depositAmount,
                                    'room_total' => $roomTotal,
                                ]);

                                $record->refresh();
                            }
                            // Final Validation - Block If Amount Due > 0
                            if ($record->amount_due > 0) {
                                Notification::make()
                                    ->title('Cannot checkout: Guest has outstanding balance.')
                                    ->danger()
                                    ->send();

                                return;
                            }
                            // finalize checkout
                            $record->update([
                                'status' => 'checked_out',
                            ]);

                            $record->room->update([
                                'status' => 'available',
                            ]);

                            Notification::make()
                                ->title('Checkout successful.')
                                ->success()
                                ->send();
                        });
                    }),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    // add damages action to add damages for this booking
                    Action::make('add-charge')
                        ->label('Charge')
                        ->icon('heroicon-o-plus')
                        ->color('danger')
                        ->visible(fn($record) => $record->status === 'checked_in')
                        ->modalHeading((function ($record) {
                            $customerName = $record->customer->full_name;
                            $roomNumber = $record->room ? $record->room->room_number : '';
                            return 'Add charges for ' . $customerName . ' (Room ' . $roomNumber . ')';
                        }))
                        ->schema([
                            Repeater::make('charges')
                                // ->relationship() //for automatic mostly for simple with no calculations
                                ->schema([
                                    Select::make('type')
                                        ->options([
                                            'damage' => 'Damage',
                                            'restaurant' => 'Restaurant',
                                            'laundry' => 'Laundry',
                                            'other' => 'Other',
                                        ])
                                        ->required()
                                        ->label('Charge Type'),
                                    TextInput::make('item_name')
                                        ->required()
                                        ->label('Item Name'),
                                    TextInput::make('quantity')
                                        ->required()
                                        ->numeric()
                                        ->label('Quantity')
                                        ->reactive()
                                        ->afterStateUpdated(function (callable $set, callable $get) {
                                            $set('price_per_item', null);
                                        }),
                                    TextInput::make('price_per_item')
                                        ->required()
                                        ->numeric()
                                        ->label('Price Per Item')
                                        ->prefix('KES')
                                        ->reactive()
                                        ->afterStateUpdated(function (callable $set, callable $get) {
                                            $quantity = $get('quantity');
                                            $pricePerItem = $get('price_per_item');
                                            if ($quantity && $pricePerItem) {
                                                $set('amount', $quantity * $pricePerItem);
                                            } else {
                                                $set('amount', null);
                                            }
                                        }),
                                    TextInput::make('amount')
                                        ->required()
                                        ->numeric()
                                        ->label('Total Amount')
                                        ->prefix('KES')
                                        ->readonly(),
                                    Textarea::make('description')
                                        ->label('Description'),
                                ])
                        ])
                        ->action(function (array $data, $record) {
                            foreach ($data['charges'] as $chargeData) {
                                $record->charges()->create([
                                    'room_id' => $record->room_id,
                                    'type' => $chargeData['type'],
                                    'item_name' => $chargeData['item_name'],
                                    'quantity' => $chargeData['quantity'],
                                    'price_per_item' => $chargeData['price_per_item'],
                                    'amount' => $chargeData['amount'],
                                    'description' => $chargeData['description'] ?? null,
                                ]);
                            }
                        }),
                    // add payment action to add payment for this booking
                    Action::make('pay')
                        ->icon('heroicon-o-currency-dollar')
                        ->color('success')
                        ->visible(fn($record) => $record->status !== 'checked_out')
                        ->modalHeading((function ($record) {
                            $customerName = $record->customer->full_name;
                            $remainingAmount = $record->amount_due;
                            return 'Add payment for ' . $customerName . ' (Remaining Amount: KES ' . number_format($remainingAmount, 2) . ')';
                        }))
                        ->schema([
                            Select::make('payment_method_id')
                                ->label('Payment Method')
                                ->options(function () {
                                    $propertyId = Filament::getTenant()->id; // current tenant
                                    return \App\Models\PaymentMethod::where('property_id', $propertyId)
                                        ->where('is_active', true)
                                        ->pluck('name', 'id');
                                }),
                            TextInput::make('amount')
                                ->required()
                                ->numeric()
                                ->label('Payment Amount')
                                ->prefix('KES')
                                ->minValue(0.01),
                            Select::make('payment_type')
                                ->options(['deposit' => 'Deposit', 'charge' => 'Charge', 'final' => 'Final', 'other' => 'Other']),
                            DateTimePicker::make('payment_date')
                                ->required()
                                ->label('Payment Date')
                                ->helperText('When the payment was made')
                                ->default(now()),
                        ])
                        ->action(function (array $data, $record) {
                            // validate payment amount does not exceed amount due
                            $totalPaid = $record->payments()->sum('amount');
                            $totalBookingAmount = $record->room_total + $record->charges()->sum('amount');
                            $remainingAmount = $totalBookingAmount - $totalPaid;
                            if ($data['amount'] > $remainingAmount) {
                                Notification::make()
                                    ->title('Payment amount cannot exceed remaining amount of ' . $remainingAmount)
                                    ->danger()
                                    ->send();
                                return;
                            }
                            // validate payment date is not in the future and not before check-in date
                            $paymentDate = Carbon::parse($data['payment_date']);
                            if ($paymentDate->gt(now())) {
                                Notification::make()
                                    ->title('Payment date cannot be in the future')
                                    ->danger()
                                    ->send();
                                return;
                            }
                            if ($paymentDate->lt(Carbon::parse($record->check_in_date))) {
                                Notification::make()
                                    ->title('Payment date cannot be before check-in date')
                                    ->danger()
                                    ->send();
                                return;
                            }
                            // dd($data);
                            // exit;
                            // create payment
                            $record->payments()->create([
                                'payment_method_id' => $data['payment_method_id'],
                                'amount' => $data['amount'],
                                'payment_type' => $data['payment_type'],
                                'payment_date' => $data['payment_date'],
                            ]);
                        }),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
