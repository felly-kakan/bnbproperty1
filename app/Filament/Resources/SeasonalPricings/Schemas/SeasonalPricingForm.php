<?php

namespace App\Filament\Resources\SeasonalPricings\Schemas;

use Closure;
use Filament\Schemas\Schema;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Utilities\Get;

class SeasonalPricingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Select::make('property_id')
                //     ->relationship('property', 'name')
                //     ->required(),
                Select::make('room_type_id')
                    ->relationship('roomType', 'name')
                    ->required()
                    ->label('Room Type')
                    ->helperText('Select the room type this seasonal pricing applies to')
                    ->preload()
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
                    ]),
                TextInput::make('season_name')
                    ->required()
                    // unique for roomtype_id
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $roomTypeId = $get('room_type_id');
                            $seasonName = $value;
                            $seasonpricings = \App\Models\SeasonalPricing::where('room_type_id', $roomTypeId)
                                ->where('season_name', $seasonName)
                                ->exists();
                            if ($seasonpricings) {
                                $fail('The season name must be unique for the selected room type.');
                            }
                        }
                    ])
                    ->label('Season Name')
                    ->placeholder('e.g., High Season, Summer, Holiday')
                    ->helperText('Give this pricing period a descriptive name'),
                DatePicker::make('start_date')
                    ->required()
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $startDate = $value;
                            $endDate = $get('end_date');
                            if ($endDate && $value > $endDate) {
                                $fail('The start date must be on or before the end date.');
                            }
                            $seasonpricings = \App\Models\SeasonalPricing::where('room_type_id', $get('room_type_id'))
                                ->where(function ($query) use ($startDate, $endDate) {
                                    $query->whereBetween('start_date', [$startDate, $endDate])
                                        ->orWhereBetween('end_date', [$startDate, $endDate])
                                        ->orWhere(function ($query) use ($startDate, $endDate) {
                                            $query->where('start_date', '<=', $startDate)
                                                ->where('end_date', '>=', $endDate);
                                        });
                                })
                                ->exists();
                            if ($seasonpricings) {
                                $fail('The selected date range overlaps with an existing seasonal pricing for this room type.');
                            }
                        }
                    ]),
                DatePicker::make('end_date')
                    ->required()
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $endDate = $value;
                            $startDate = $get('start_date');
                            if ($startDate && $value < $startDate) {
                                $fail('The end date must be on or after the start date.');
                            }
                            $seasonpricings = \App\Models\SeasonalPricing::where('room_type_id', $get('room_type_id'))
                                ->where(function ($query) use ($startDate, $endDate) {
                                    $query->whereBetween('start_date', [$startDate, $endDate])
                                        ->orWhereBetween('end_date', [$startDate, $endDate])
                                        ->orWhere(function ($query) use ($startDate, $endDate) {
                                            $query->where('start_date', '<=', $startDate)
                                                ->where('end_date', '>=', $endDate);
                                        });
                                })
                                ->exists();
                            if ($seasonpricings) {
                                $fail('The selected date range overlaps with an existing seasonal pricing for this room type.');
                            }
                        }
                    ]),
                TextInput::make('price_per_night')
                    ->required()
                    ->numeric()
                    ->prefix('KES')
                    ->step(0.01)
                    ->helperText('Override price for this season'),

            ]);
    }
}
