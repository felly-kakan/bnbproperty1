<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\RoomType;
use Carbon\Carbon;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('check_in_date')
                    ->required()
                    ->reactive()
                    // ->rules([
                    //     fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                    //         $checkIn = Carbon::parse($value);
                    //         if ($checkIn->isPast()) {
                    //             $fail('The check-in date cannot be in the past.');
                    //         }
                    //         $checkOut = $get('check_out_date');
                    //         if ($checkOut && $checkIn->gt(Carbon::parse($checkOut))) {
                    //             $fail('The check-in date must be on or before the check-out date.');
                    //         }
                    //     }
                    // ])
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        $set('number_of_nights', null);
                        $set('check_out_date', null);
                        self::calculateBaseAmount($get, $set);
                        // Auto-set status based on check-in date
                        $checkInDate = Carbon::parse($get('check_in_date'));
                        $today = Carbon::today();

                        if ($checkInDate->isToday()) {
                            $set('status', 'checked_in'); // Walk-in
                        }else {
                            $set('status', 'reserved'); // Past date, but allow for backdated bookings
                        }
                    }),
                DatePicker::make('check_out_date')
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateNights($get, $set);
                        self::calculatePrice_per_Night($get, $set);
                        self::calculateBaseAmount($get, $set);
                    }),
                TextInput::make('number_of_nights')
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateCheckout($get, $set);
                        self::calculatePrice_per_Night($get, $set);
                        self::calculateBaseAmount($get, $set);
                    }),
                Select::make('customer_id')
                    ->relationship('customer', 'full_name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('full_name')
                            ->required(),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->unique(modifyRuleUsing: fn($rule) => $rule->where('property_id', Filament::getTenant()->id)),
                        TextInput::make('phone')
                            ->tel()
                            ->unique(modifyRuleUsing: fn($rule) => $rule->where('property_id', Filament::getTenant()->id)),
                    ]),
                Select::make('room_type_id')
                    ->relationship(
                        'roomType',
                        'name',
                        fn($query) => $query->where('property_id', Filament::getTenant()->id)->where('is_active', true)
                    )
                    ->required()
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->required()
                            ->unique(
                                modifyRuleUsing: fn(Unique $rule) => $rule->where('property_id', Filament::getTenant()->id),
                            ),
                        TextInput::make('price_per_night')
                            ->required()
                            ->numeric(),
                        TextInput::make('max_occupancy')
                            ->required()
                            ->numeric()
                            ->default(1),
                        Textarea::make('description')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->required()
                            ->default(true),
                    ])
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        $set('room_id', null);
                        self::calculatePrice_per_Night($get, $set);
                        self::calculateBaseAmount($get, $set);
                        self::calculateDepositAmount($get, $set);
                    }),
                Select::make('room_id')
                    // ->label('Room Number')
                    ->native(false)
                    ->options(function (callable $get, $record) {
                        $roomTypeId = $get('room_type_id');
                        $checkIn = $get('check_in_date');
                        $checkOut = $get('check_out_date');
                        if (!$roomTypeId || !$checkIn || !$checkOut) {
                            return [];
                        }
                        $rooms = \App\Models\Room::where('room_type_id', $roomTypeId)
                            ->where('property_id', Filament::getTenant()->id)
                            ->get();
                        // return $rooms->pluck('room_number', 'id')->toArray();

                        // Filter rooms based on availability
                        $availableRooms = $rooms->filter(function ($room) use ($checkIn, $checkOut, $record) {
                            return $room->isAvailable($checkIn, $checkOut, $record?->id);
                        });


                        return $availableRooms->pluck('room_number', 'id')->toArray();
                    })
                    ->required()
                    ->searchable()
                    ->reactive()
                    ->createOptionForm([
                        Select::make('room_type_id')
                            ->relationship('roomType', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('room_number')
                            ->required(),
                        Select::make('status')
                            ->options([
                                'available' => 'Available',
                                'occupied' => 'Occupied',
                                'maintenance' => 'Maintenance',
                                'reserved' => 'Reserved',
                            ])
                            ->default('available')
                            ->required(),
                        Textarea::make('description')
                            ->columnSpanFull(),
                    ])
                    ->createOptionUsing(function (array $data) {
                        $room = \App\Models\Room::create([
                            'room_type_id' => $data['room_type_id'],
                            'room_number' => $data['room_number'],
                            'status' => $data['status'],
                            'description' => $data['description'] ?? null,
                            // 'property_id' => Filament::getTenant()->id,
                        ]);
                        return $room->room_number;
                    }),
                TextInput::make('price_per_night')
                    ->required()
                    ->numeric()
                    ->prefix('KES')
                    ->reactive()
                    ->readOnly()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateBaseAmount($get, $set);
                    }),
                TextInput::make('base_amount')
                    ->required()
                    ->numeric()
                    ->prefix('KES')
                    ->readOnly()
                    ->reactive(),
                Select::make('discount_type')
                    ->options(['none' => 'None', 'fixed' => 'Fixed', 'percentage' => 'Percentage'])
                    ->default('none')
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        // reset when type changes
                        $set('discount_value', null);
                        $set('discount_amount', 0);
                    }),
                TextInput::make('discount_value')
                    ->numeric()
                    ->hidden(fn(callable $get) => $get('discount_type') === 'none')
                    ->reactive()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateDiscountAmount($get, $set);
                    }),
                TextInput::make('discount_amount')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('KES')
                    ->readOnly()
                    ->helperText('Discount amount to be deducted from the base amount'),
                Select::make('deposit_type')
                    ->options(['none' => 'None', 'fixed' => 'Fixed', 'percentage' => 'Percentage'])
                    ->default('none')
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        // reset when type changes
                        $set('deposit_value', null);
                        $set('deposit_amount', 0);
                    }),
                TextInput::make('deposit_value')
                    ->numeric()
                    ->reactive()
                    ->hidden(fn(callable $get) => $get('deposit_type') === 'none')
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateDepositAmount($get, $set);
                    }),
                TextInput::make('deposit_amount')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('KES')
                    ->readOnly()
                    ->helperText('Amount required to secure the booking'),
                TextInput::make('room_total')
                    ->required()
                    ->numeric()
                    ->prefix('KES')
                    ->reactive()
                    ->readOnly(),
                TextInput::make('first_payment')
                    ->label('Amount Paid')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('KES')
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $roomAmount = floatval($get('room_total') ?? 0);
                            $depositAmount = floatval($get('deposit_amount') ?? 0);
                            // if ($value <= 0) {
                            //     $fail('The amount paid cannot be negative or zero.');
                            // }
                            if ($roomAmount > 0 && $value > $roomAmount) {
                                $fail('The amount paid cannot exceed the total amount.');
                            }
                            if ($depositAmount > 0 && $value < $depositAmount) {
                                $fail('The amount paid must be at least the deposit amount to secure the booking.');
                            }
                        }
                    ])
                    ->reactive()
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateAmountDue($get, $set);
                    })
                    ->hiddenOn('edit'),
                Select::make('payment_method_id')
                    ->label('Payment Method')
                    ->options(function () {
                        $propertyId = Filament::getTenant()->id; // current tenant
                        return \App\Models\PaymentMethod::where('property_id', $propertyId)
                            ->where('is_active', true)
                            ->pluck('name', 'id');
                    })
                    // ->required()
                    ->reactive()
                    ->preload()
                    ->searchable()
                    ->hiddenOn('edit'),
                TextInput::make('amount_due')
                    ->required()
                    ->numeric()
                    ->prefix('KES')
                    ->readOnly()
                    ->dehydrated(false)
                    ->hiddenOn('edit')
                    ->helperText('Total amount minus amount paid'),
                Select::make('status')
                    ->options([
                        'reserved' => 'Reserved',
                        'checked_in' => 'Checked in',

                    ])
                    ->default('reserved')
                    ->required(),
            ]);
    }

    // calculate number of nights based on check in and check out dates
    public static function calculateNights(Get $get, Set $set)
    {
        $checkIn = $get('check_in_date');
        $checkOut = $get('check_out_date');

        if (!$checkIn || !$checkOut) {
            $set('number_of_nights', 0);
            return;
        }
        $property = Filament::getTenant();
        $checkOutTime = $property->check_out_time;
        $checkInDate = Carbon::parse($checkIn)->startOfDay();
        $checkOutDate = Carbon::parse($checkOut)->setTimeFromTimeString($checkOutTime);
        $numberOfNights = $checkInDate->diffInDays($checkOutDate);
        // dd($numberOfNights);
        $set('number_of_nights', (int)$numberOfNights);
        self::calculateBaseAmount($get, $set);
    }
    // calculate check out date based on check in date and number of nights
    public static function calculateCheckout(Get $get, Set $set)
    {
        $checkIn = $get('check_in_date');
        $numberOfNights = (int)$get('number_of_nights');
        if (!$checkIn || !$numberOfNights) {
            $set('check_out_date', null);
            return;
        }
        // check property check out time
        $property = Filament::getTenant();
        $checkOutTime = $property->check_out_time;
        $checkInDate = Carbon::parse($checkIn)->startOfDay();
        $checkOutDate = $checkInDate->copy()->addDays($numberOfNights)->setTimeFromTimeString($checkOutTime);

        $set('check_out_date', $checkOutDate->toDateString());
    }
    // calculate price based on room type and number of nightsand seasonal pricing
    public static function calculatePrice_per_Night(Get $get, Set $set)
    {
        $roomTypeId = $get('room_type_id');
        $checkIn = $get('check_in_date');

        if (!$roomTypeId || !$checkIn) {
            $set('price_per_night', 0);
            return;
        }
        $roomType = RoomType::find($roomTypeId);
        if (!$roomType) {
            $set('price_per_night', 0);
            return;
        }
        $pricePerNight = $roomType->price_per_night;

        $seasonalPrice = $roomType->seasonalPricings()
            ->where('start_date', '<=', $checkIn)
            ->where('end_date', '>=', $checkIn)
            ->first();

        if ($seasonalPrice) {
            $pricePerNight = $seasonalPrice->price_per_night;
        }

        $set('price_per_night', floatval($pricePerNight));
    }
    // base amount = price per night * number of nights
    public static function calculateBaseAmount(Get $get, Set $set)
    {
        $pricePerNight = floatval($get('price_per_night') ?? 0);
        $numberOfNights = intval($get('number_of_nights') ?? 0);

        // Only calculate if both values are greater than 0
        if ($pricePerNight > 0 && $numberOfNights > 0) {
            $baseAmount = $pricePerNight * $numberOfNights;
            $set('base_amount', floatval($baseAmount));
        } else {
            $set('base_amount', 0);
        }
        self::calculateRoomTotal($get, $set);
    }
    // calculate discount amount based on discount type and value
    public static function calculateDiscountAmount(Get $get, Set $set)
    {
        $baseAmount = floatval($get('base_amount'));
        $discountType = $get('discount_type');
        $discountValue = floatval($get('discount_value') ?? 0);
        if ($discountType === 'none' || $baseAmount <= 0 || $discountValue <= 0) {
            $set('discount_amount', 0);
            self::calculateRoomTotal($get, $set);
            return;
        }
        if ($discountType === 'percentage') {
            $discountAmount = ($baseAmount * $discountValue) / 100;
        } else if ($discountType === 'fixed') {
            $discountAmount = $discountValue;
        } else {
            $discountAmount = 0;
        }
        $set('discount_amount', floatval($discountAmount));
        self::calculateRoomTotal($get, $set);
    }
    // calculate deposit amount based on deposit type and value
    public static function calculateDepositAmount(Get $get, Set $set)
    {
        $roomAmount = floatval($get('room_total'));
        $depositType = $get('deposit_type');
        $depositValue = floatval($get('deposit_value') ?? 0);
        if ($depositType === 'none' || $roomAmount <= 0 || $depositValue <= 0) {
            $set('deposit_amount', 0);
            return;
        }
        if ($depositType === 'percentage') {
            $depositAmount = ($roomAmount * $depositValue) / 100;
        } else if ($depositType === 'fixed') {
            $depositAmount = $depositValue;
        } else {
            $depositAmount = 0;
        }
        $set('deposit_amount', floatval($depositAmount));
    }
    // calculate total amount = base amount - discount amount
    public static function calculateRoomTotal(Get $get, Set $set)
    {
        $baseAmount = floatval($get('base_amount'));
        $discountAmount = floatval($get('discount_amount') ?? 0);
        $roomAmount = max(0, $baseAmount - $discountAmount); //prevent negative total
        $set('room_total', floatval($roomAmount));
        self::calculateDepositAmount($get, $set);
        self::calculateAmountDue($get, $set);
    }
    public static function calculateAmountDue(Get $get, Set $set)
    {
        $roomAmount = floatval($get('room_total'));
        $firstPayment = floatval($get('first_payment') ?? 0);
        if ($firstPayment <= 0) {
            $set('amount_due', $roomAmount);
            return;
        }
        if ($roomAmount <= 0) {
            $set('amount_due', 0);
            return;
        }
        $amountDue = max(0, $roomAmount - $firstPayment); //prevent negative due
        $set('amount_due', floatval($amountDue));
    }
}
