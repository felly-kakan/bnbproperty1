<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Schemas\Schema;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;

class RoomForm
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
            ]);
    }
}
