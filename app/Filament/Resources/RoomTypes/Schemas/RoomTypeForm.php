<?php

namespace App\Filament\Resources\RoomTypes\Schemas;

use Closure;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

class RoomTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns([
                'default' => 1,
                'md' => 4,
                'xl' => 4,
            ])
            ->components([
                // Select::make('property_id')
                //     ->relationship('property', 'name')
                //     ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('price_per_night')
                    ->required()
                    ->numeric(),
                TextInput::make('max_occupancy')
                    ->required()
                    ->numeric()
                    ->default(1),
                Toggle::make('is_active')
                    ->required()
                    ->default(true)
                    ->inline(false),
                Textarea::make('description')
                    ->columnSpanFull(),

            ]);
    }
}
